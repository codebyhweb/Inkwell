import Constants from 'expo-constants';
import { Platform } from 'react-native';

/** Port the NexaPHP backend dev server listens on. */
const BACKEND_PORT = 7272;

/**
 * Resolve the backend host during development.
 * - Physical device: the Expo dev-server `hostUri` exposes the dev machine's
 *   LAN IP, which is exactly where the PHP server runs.
 * - Android emulator: the host machine is reachable at 10.0.2.2.
 * - iOS simulator / web: localhost works directly.
 */
function resolveHost(): string {
  const hostUri =
    Constants.expoConfig?.hostUri ??
    (Constants as unknown as { expoGoConfig?: { debuggerHost?: string } })
      .expoGoConfig?.debuggerHost;

  const host = hostUri?.split(':')[0];
  if (host && host !== 'localhost' && host !== '127.0.0.1') {
    return host;
  }

  if (Platform.OS === 'android') {
    return '10.0.2.2';
  }
  return 'localhost';
}

export const API_BASE_URL = `http://${resolveHost()}:${BACKEND_PORT}/api`;
