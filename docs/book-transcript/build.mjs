// Builds an importer JSON file from a folder of lesson transcripts.
//
//   node docs/book-transcript/build.mjs 01-faith
//     reads  docs/book-transcript/01-faith/*.md  (+ topic.json, quiz.json)
//     writes database/data/book/01-faith.json
//
// Transcript format (one file per lesson, book wording kept as-is):
//   @id / @order / @title_am / @title_en / @summary_am / @pages / @media   lesson fields
//   LEAD: text                  intro paragraph (larger text)
//   ## / ### / #### text         heading
//   STEP(title): text           numbered step; the app numbers steps 1..N across
//                               the whole lesson, so use one run of steps per
//                               lesson (a second list should be "1. item" lines)
//   NOTE(label): text           "good to know" box
//   QUOTE: text | citation      Qur'an / hadith quote
//   ACCORDION: + "- q || a"     expandable questions
//   "- item" / "1. item"        list (long items become paragraphs)
//   <!-- ... -->                ignored (transcriber notes)
//   anything else               paragraph (blank line between paragraphs)
import fs from "node:fs";
import path from "node:path";
import { fileURLToPath } from "node:url";

const here = path.dirname(fileURLToPath(import.meta.url));
const topic = process.argv[2];
if (!topic) throw new Error("usage: node build.mjs <topic-folder>");
const dir = path.join(here, topic);
const meta = JSON.parse(fs.readFileSync(path.join(dir, "topic.json"), "utf8"));
const quizzes = JSON.parse(fs.readFileSync(path.join(dir, "quiz.json"), "utf8"));
const LIST_MAX = 250;

function parseLesson(file) {
  const raw = fs.readFileSync(file, "utf8").replace(/<!--[\s\S]*?-->/g, "");
  const lesson = { _media: [] };
  const blocks = [];
  let para = [];
  let list = null; // {ordered, items}
  let accordion = null;
  let stepGroups = 0;
  let inSteps = false;
  let laterStepNo = 0;

  const flushPara = () => {
    if (para.length) blocks.push({ type: "paragraph", text: para.join(" ").trim() });
    para = [];
  };
  const flushList = () => {
    if (!list) return;
    if (list.items.every((t) => t.length <= LIST_MAX && !/\*\*/.test(t))) {
      blocks.push({ type: "list", items: list.items });
    } else {
      list.items.forEach((t, i) =>
        blocks.push({ type: "paragraph", text: list.ordered ? `${i + 1}. ${t}` : `• ${t}` }),
      );
    }
    list = null;
  };
  const flushAccordion = () => {
    if (accordion) blocks.push({ type: "accordion", items: accordion });
    accordion = null;
  };
  const flushAll = () => { flushPara(); flushList(); flushAccordion(); };

  for (const line0 of raw.split(/\r?\n/)) {
    const line = line0.trimEnd();
    let m;
    if ((m = line.match(/^@(\w+)\s+(.*)$/))) {
      if (m[1] === "media") lesson._media.push(m[2]);
      else lesson[m[1]] = m[1] === "order" ? Number(m[2]) : m[2];
      continue;
    }
    if (accordion && (m = line.match(/^-\s+(.+?)\s*\|\|\s*(.+)$/))) {
      accordion.push({ title: m[1], text: m[2] });
      continue;
    }
    if (line.trim() === "") { flushPara(); if (!list && !accordion) {} continue; }
    if ((m = line.match(/^STEP\((.+?)\):\s*(.*)$/))) {
      flushAll();
      if (!inSteps) { inSteps = true; stepGroups++; laterStepNo = 0; }
      if (stepGroups === 1) blocks.push({ type: "step", title: m[1], text: m[2] });
      else blocks.push({ type: "paragraph", text: `**${++laterStepNo}. ${m[1]}፡** ${m[2]}` });
      continue;
    }
    if ((m = line.match(/^LEAD:\s*(.*)$/))) { flushAll(); blocks.push({ type: "paragraph", lead: true, text: m[1] }); continue; }
    if ((m = line.match(/^#{2,4}\s+(.*)$/))) { flushAll(); blocks.push({ type: "heading", text: m[1].replace(/[፡:]-?\s*$/, "").trim() }); continue; }
    if ((m = line.match(/^NOTE\((.+?)\):\s*(.*)$/))) { flushAll(); blocks.push({ type: "note", label: m[1], text: m[2] }); continue; }
    if ((m = line.match(/^QUOTE:\s*(.*?)\s*\|\s*(.*)$/))) { flushAll(); blocks.push({ type: "quote", text: m[1], citation: m[2] }); continue; }
    if (line.startsWith("ACCORDION:")) { flushAll(); accordion = []; continue; }
    if ((m = line.match(/^(-|\d+\.)\s+(.*)$/))) {
      flushPara(); flushAccordion();
      const ordered = m[1] !== "-";
      if (!list || list.ordered !== ordered) { flushList(); list = { ordered, items: [] }; }
      list.items.push(m[2]);
      continue;
    }
    flushList(); flushAccordion();
    para.push(line.trim());
  }
  flushAll();

  for (const k of ["id", "order", "title_am"]) if (!lesson[k]) throw new Error(`${file}: missing @${k}`);
  return { lesson, blocks };
}

const files = fs.readdirSync(dir).filter((f) => /^\d+.*\.md$/.test(f)).sort();
const lessons = files.map((f) => {
  const { lesson, blocks } = parseLesson(path.join(dir, f));
  const quiz = quizzes[lesson.id];
  if (!quiz) throw new Error(`quiz.json has no questions for ${lesson.id}`);
  return {
    id: lesson.id,
    order: lesson.order,
    title_am: lesson.title_am,
    ...(lesson.title_en && { title_en: lesson.title_en }),
    ...(lesson.summary_am && { summary_am: lesson.summary_am }),
    status: "complete",
    points: 10,
    ...(lesson.pages && { _source_pages: lesson.pages }),
    _media: lesson._media,
    content_am: blocks,
    quiz,
  };
});

const out = {
  _notes: `${meta.title_am} (${meta.title_en}) ${meta.source ?? "from the book ለአዲስ ሰለምቴ መመሪያ"}. Built by docs/book-transcript/build.mjs from docs/book-transcript/${topic}/ — edit the transcripts or quiz.json there and rebuild instead of editing this file. Import: php artisan noor:import-content database/data/book/${topic}.json --keep`,
  paths: [{
    id: meta.path_id, order: meta.order, title_am: meta.title_am, title_en: meta.title_en,
    levels: [{ id: meta.level_id, order: 1, title_am: meta.level_title_am, lessons }],
  }],
};

const target = path.join(here, "..", "..", "database", "data", "book", `${topic}.json`);
fs.writeFileSync(target, JSON.stringify(out, null, 2) + "\n");
const nBlocks = lessons.reduce((n, l) => n + l.content_am.length, 0);
const nQ = lessons.reduce((n, l) => n + l.quiz.length, 0);
console.log(`${topic}: ${lessons.length} lessons, ${nBlocks} blocks, ${nQ} questions -> ${path.relative(process.cwd(), target)}`);
