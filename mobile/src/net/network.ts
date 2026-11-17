import NetInfo, { type NetInfoState } from '@react-native-community/netinfo';

import { createStore } from '@/lib/store';

/** Whether the phone can reach the internet, and whether it's on Wi-Fi. */
export const networkStore = createStore<{ online: boolean; wifi: boolean; known: boolean }>({ online: true, wifi: false, known: false });

const read = (state: NetInfoState) => ({
  online: state.isConnected === true && state.isInternetReachable !== false,
  wifi: state.type === 'wifi' || state.type === 'ethernet',
  known: true,
});

let started = false;

/** Starts listening once; calls onOnline every time the connection comes back. */
export function startNetworkWatch(onOnline: () => void) {
  if (started) return;
  started = true;
  NetInfo.addEventListener((state) => {
    const before = networkStore.get().online;
    const next = read(state);
    networkStore.set(next);
    if (next.online && !before) onOnline();
  });
  NetInfo.fetch().then((state) => networkStore.set(read(state)));
}

export const isOnline = () => networkStore.get().online;
export const isWifi = () => networkStore.get().wifi;
export const useNetwork = () => networkStore.use();

/** Asks the system right now (for "Try again" buttons). */
export async function checkOnline(): Promise<boolean> {
  const next = read(await NetInfo.fetch());
  networkStore.set(next);
  return next.online;
}
