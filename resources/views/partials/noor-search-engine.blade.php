<script>
    /**
     * Smart search over the lesson/guide/task index (App\Support\SearchIndex),
     * shared by the Ask Rihla chat and the search page. Matching runs on the
     * phone, so it is instant and works offline. Amharic spelling variants
     * (ሀ/ሐ/ኀ, ሰ/ሠ, አ/ዐ, ጸ/ፀ …) count as the same letter, and admin-defined
     * synonyms (ሰላት = ሶላት = prayer) are expanded.
     */
    function noorSearchNormalize(text) {
        // Same length in and out (UTF-16), so match positions stay valid in the original text.
        let out = '';
        for (const ch of String(text || '')) {
            let c = ch.codePointAt(0);
            if (c >= 0x1210 && c <= 0x1217) c -= 0x10;        // ሐ → ሀ
            else if (c >= 0x1280 && c <= 0x1287) c -= 0x80;   // ኀ → ሀ
            else if (c >= 0x1220 && c <= 0x1227) c += 0x10;   // ሠ → ሰ
            else if (c >= 0x12D0 && c <= 0x12D7) c -= 0x30;   // ዐ → አ
            else if (c >= 0x1340 && c <= 0x1347) c -= 0x08;   // ፀ → ጸ
            if (c === 0x1203) c = 0x1200;                     // ሃ → ሀ
            else if (c === 0x12A3) c = 0x12A0;                // ኣ → አ
            else if (c === 0x12C9) c = 0x12CD;                // ዉ → ው
            let n = String.fromCodePoint(c);
            if ((c >= 0x1360 && c <= 0x1368) || /[^\p{L}\p{N}]/u.test(n)) n = ' '.repeat(n.length);
            else { const low = n.toLowerCase(); n = low.length === n.length ? low : n; }
            out += n;
        }
        return out;
    }

    function noorEscape(s) {
        return String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    const noorSearchEngine = {
        docs: null,
        synonyms: [],
        loading: null,

        /** Downloads (or reads the phone's copy of) the index once per page. */
        load() {
            this.loading = this.loading || apiFetch('/api/v1/search/index').then(index => {
                this.synonyms = index.synonyms.map(group => group.map(noorSearchNormalize).map(s => s.trim()).filter(Boolean));
                this.docs = index.docs.map(doc => ({
                    ...doc,
                    nTitle: noorSearchNormalize(doc.title),
                    nSub: noorSearchNormalize(doc.sub),
                    sections: doc.s.map(([block, text]) => ({ block, text, n: noorSearchNormalize(text) })),
                }));
            }).catch(e => { this.loading = null; throw e; });
            return this.loading;
        },

        /** Question words and fillers that say nothing about the topic ("how do I …", "… ምንድን ነው"). */
        STOP_WORDS: new Set(['how', 'do', 'does', 'did', 'is', 'are', 'was', 'the', 'what', 'why', 'when', 'where', 'who', 'which',
            'an', 'of', 'to', 'in', 'on', 'my', 'me', 'can', 'could', 'should', 'about', 'you', 'it', 'and', 'or', 'for', 'with',
            'please', 'tell', 'there', 'that', 'this', 'be', 'if', 'at', 'by', 'from', 'we', 'our',
            'ምንድን', 'ምንድነው', 'ምን', 'ነው', 'ናቸው', 'እና', 'ስለ', 'ላይ', 'ውስጥ', 'እባክህ', 'እባክሽ', 'እባኮ', 'ወይስ', 'ወይም', 'ነበር',
            'እንዴት', 'ለምን', 'መቼ', 'የት', 'ማን', 'ማለት', 'ይቻላል', 'አለብኝ', 'አለብን']
            .map(noorSearchNormalize)),

        /** Query → term groups; each group is a word plus its synonyms. */
        terms(query) {
            let words = noorSearchNormalize(query).split(' ').filter(w => w.length >= 2);
            const meaningful = words.filter(w => !this.STOP_WORDS.has(w));
            if (meaningful.length) words = meaningful;
            return words.map(word => {
                const group = new Set([word]);
                for (const syn of this.synonyms) {
                    // Whole word, or (from 3 letters) the start of a synonym while still typing.
                    if (syn.some(s => s === word || (word.length >= 3 && s.startsWith(word)))) syn.forEach(s => group.add(s));
                }
                return [...group];
            });
        },

        /**
         * Best matches first: [{ doc, href, titleHtml, snippetHtml }].
         * `partial` is true when nothing contained every word (e.g. "ጉስል ማድረግ"),
         * so these are the results with the most of them.
         */
        search(query, limit = 40) {
            const groups = this.terms(query);
            if (!groups.length || !this.docs) return { results: [], partial: false };

            const scored = [];
            const docsWith = groups.map(() => 0);
            for (const doc of this.docs) {
                let best = null, bestScore = 0;
                const groupScores = groups.map((group, gi) => {
                    let groupScore = 0;
                    for (const term of group) {
                        groupScore += this.count(doc.nTitle, term, 12) + this.count(doc.nSub, term, 3);
                        for (const section of doc.sections) {
                            const s = this.count(section.n, term, 1);
                            if (s) {
                                groupScore += Math.min(s, 4);
                                if (s > bestScore) { bestScore = s; best = section; }
                            }
                        }
                    }
                    if (groupScore) docsWith[gi]++;
                    return groupScore;
                });
                if (groupScores.some(Boolean)) scored.push({ doc, groupScores, best, matched: groupScores.filter(Boolean).length });
            }
            // Rare words matter more than common ones (ሐጅ beats እንዴት), like a search engine's IDF.
            const weights = docsWith.map(n => Math.log(1 + this.docs.length / Math.max(1, n)));
            for (const r of scored) r.score = r.groupScores.reduce((sum, s, gi) => sum + s * weights[gi], 0);
            const most = Math.max(0, ...scored.map(r => r.matched));
            const kept = scored.filter(r => r.matched === most).sort((a, b) => b.score - a.score);
            const allTerms = groups.flat();

            return {
                // Most words found counts as an answer; only say "couldn't find all of that" when under half matched.
                partial: most > 0 && most / groups.length < 0.5,
                results: kept.slice(0, limit).map(r => ({
                    doc: r.doc,
                    titleHtml: this.highlight(r.doc.title, r.doc.nTitle, allTerms),
                    snippetHtml: r.best ? this.snippet(r.best, allTerms) : '',
                    href: r.doc.url + (r.best && r.best.block !== null ? '#b' + r.best.block : ''),
                })),
            };
        },

        /** Occurrences of term in text; a match at the start of a word counts double. */
        count(text, term, weight) {
            let n = 0, i = text.indexOf(term);
            while (i !== -1 && n < 20) {
                n += (i === 0 || text[i - 1] === ' ') ? 2 : 1;
                i = text.indexOf(term, i + term.length);
            }
            return n * weight;
        },

        ranges(normalized, terms) {
            const ranges = [];
            for (const term of terms) {
                let i = normalized.indexOf(term);
                while (i !== -1) { ranges.push([i, i + term.length]); i = normalized.indexOf(term, i + term.length); }
            }
            ranges.sort((a, b) => a[0] - b[0]);
            return ranges.filter((r, k) => !k || r[0] >= ranges[k - 1][1]);
        },

        highlight(original, normalized, terms, from = 0, to = original.length) {
            let html = '', pos = from;
            for (const [a, b] of this.ranges(normalized, terms)) {
                if (a < from || b > to) continue;
                html += noorEscape(original.slice(pos, a)) + '<mark>' + noorEscape(original.slice(a, b)) + '</mark>';
                pos = b;
            }
            return html + noorEscape(original.slice(pos, to));
        },

        /** ~160 characters around the first match. */
        snippet(section, terms) {
            const first = this.ranges(section.n, terms)[0];
            const start = first ? Math.max(0, first[0] - 50) : 0;
            const end = Math.min(section.text.length, start + 160);
            return (start > 0 ? '… ' : '') + this.highlight(section.text, section.n, terms, start, end) + (end < section.text.length ? ' …' : '');
        },

        /** Lets admins see what people looked for and didn't find (Settings → Searches with no results). */
        reportMiss(query) {
            const q = String(query).trim();
            if (q.length < 2 || !navigator.onLine) return;
            apiFetch('/api/v1/search/misses', { method: 'POST', body: JSON.stringify({ q }) }).catch(() => {});
        },

        kinds() {
            return {
                lesson: { label: t('Lessons'), icon: 'book-open' },
                guide: { label: t('Guides'), icon: 'graduation-cap' },
                task: { label: t('Daily tasks'), icon: 'square-check' },
            };
        },
    };
</script>
