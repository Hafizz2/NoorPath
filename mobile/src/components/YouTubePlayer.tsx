import * as WebBrowser from 'expo-web-browser';
import { useState } from 'react';
import { ActivityIndicator, View } from 'react-native';
import { WebView } from 'react-native-webview';

import { SITE_URL } from '@/config';
import { useTheme } from '@/theme/theme';

/**
 * A YouTube video playing inside the lesson, in YouTube's privacy-enhanced
 * player (youtube-nocookie.com), the same embed the web app uses.
 *
 * The player is loaded from a small page with the site as its address:
 * YouTube refuses embeds that come without a referring site ("Error 153").
 * Anything that would leave YouTube (the logo, "Watch on YouTube") opens in
 * the browser instead of inside the app.
 */
const ALLOWED = /^https:\/\/(www\.)?(youtube-nocookie\.com|youtube\.com|google\.com|googlevideo\.com|gstatic\.com|ytimg\.com)\//;

export function YouTubePlayer({ embedUrl, title }: { embedUrl: string; title?: string }) {
  const { c } = useTheme();
  const [loading, setLoading] = useState(true);
  const src = embedUrl + (embedUrl.includes('?') ? '&' : '?') + 'playsinline=1&rel=0&modestbranding=1';

  const html = `<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="referrer" content="strict-origin-when-cross-origin">
<style>html,body{margin:0;height:100%;background:#000}iframe{position:absolute;inset:0;width:100%;height:100%;border:0}</style></head>
<body><iframe src="${src}" title="${(title ?? 'Video').replace(/"/g, '&quot;')}"
allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen
referrerpolicy="strict-origin-when-cross-origin"></iframe></body></html>`;

  return (
    <View style={{ width: '100%', aspectRatio: 16 / 9, borderRadius: 16, overflow: 'hidden', backgroundColor: '#000' }}>
      <WebView
        source={{ html, baseUrl: SITE_URL }}
        originWhitelist={['*']}
        allowsFullscreenVideo
        allowsInlineMediaPlayback
        mediaPlaybackRequiresUserAction
        javaScriptEnabled
        domStorageEnabled
        setSupportMultipleWindows={false}
        style={{ backgroundColor: '#000' }}
        onLoadEnd={() => setLoading(false)}
        onShouldStartLoadWithRequest={(request) => {
          if (request.url.startsWith('about:') || request.url.startsWith(SITE_URL) || ALLOWED.test(request.url)) {
            // Inside the player frame: fine. A top-level jump to youtube.com (logo tap) goes to the browser.
            if (request.isTopFrame && /^https:\/\/(www\.)?youtube\.com\/watch/.test(request.url)) {
              WebBrowser.openBrowserAsync(request.url);
              return false;
            }
            return true;
          }
          WebBrowser.openBrowserAsync(request.url);
          return false;
        }}
      />
      {loading ? (
        <View style={{ position: 'absolute', inset: 0, alignItems: 'center', justifyContent: 'center' }} pointerEvents="none">
          <ActivityIndicator color={c.heroAccent} />
        </View>
      ) : null}
    </View>
  );
}
