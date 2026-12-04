import { useEffect, useRef, useState, type RefObject } from 'react';
import { Keyboard, type NativeScrollEvent, type NativeSyntheticEvent, type ScrollViewInstance, TextInput } from 'react-native';

/**
 * Keeps what the learner is typing visible above the phone's keyboard.
 *
 * The app draws edge to edge, so Android doesn't shrink the screen when the
 * keyboard opens. A scrolling screen uses this hook: it gets extra room at
 * the bottom (`bottomInset`, the keyboard's height) and, when the keyboard
 * appears, scrolls the focused text box up until it sits above the keyboard.
 *
 *   const kb = useKeyboardAware(scrollRef);
 *   <ScrollView ref={scrollRef} onScroll={kb.onScroll} scrollEventThrottle={16}
 *     contentContainerStyle={{ paddingBottom: 32 + kb.bottomInset }} />
 */
const GAP = 24;

export function useKeyboardAware(scrollRef: RefObject<ScrollViewInstance | null>) {
  const [height, setHeight] = useState(0);
  const offset = useRef(0);

  useEffect(() => {
    const reveal = (keyboardTop: number) => {
      const input = TextInput.State.currentlyFocusedInput?.() as unknown as { measureInWindow?: (cb: (x: number, y: number, w: number, h: number) => void) => void } | null;
      if (!input?.measureInWindow) return;
      input.measureInWindow((_x, y, _w, h) => {
        const overlap = y + h + GAP - keyboardTop;
        if (overlap > 0) scrollRef.current?.scrollTo({ y: offset.current + overlap, animated: true });
      });
    };
    const show = Keyboard.addListener('keyboardDidShow', (e) => {
      setHeight(e.endCoordinates.height);
      // After the extra room has been laid out.
      setTimeout(() => reveal(e.endCoordinates.screenY), 60);
    });
    const hide = Keyboard.addListener('keyboardDidHide', () => setHeight(0));
    return () => {
      show.remove();
      hide.remove();
    };
  }, [scrollRef]);

  return {
    bottomInset: height,
    onScroll: (e: NativeSyntheticEvent<NativeScrollEvent>) => {
      offset.current = e.nativeEvent.contentOffset.y;
    },
  };
}

/** Just the keyboard's height (0 when closed), for sheets and bars pinned to the bottom. */
export function useKeyboardHeight() {
  const [height, setHeight] = useState(0);
  useEffect(() => {
    const show = Keyboard.addListener('keyboardDidShow', (e) => setHeight(e.endCoordinates.height));
    const hide = Keyboard.addListener('keyboardDidHide', () => setHeight(0));
    return () => {
      show.remove();
      hide.remove();
    };
  }, []);
  return height;
}
