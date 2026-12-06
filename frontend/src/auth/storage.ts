import { Platform } from 'react-native';
import * as SecureStore from 'expo-secure-store';

/** SecureStore on native; in-memory fallback for web (where SecureStore is unavailable). */
const isNative = Platform.OS !== 'web';
const mem = new Map<string, string>();

export async function getItem(key: string): Promise<string | null> {
  if (isNative) {
    return SecureStore.getItemAsync(key);
  }
  return mem.get(key) ?? null;
}

export async function setItem(key: string, value: string): Promise<void> {
  if (isNative) {
    return SecureStore.setItemAsync(key, value);
  }
  mem.set(key, value);
}

export async function deleteItem(key: string): Promise<void> {
  if (isNative) {
    return SecureStore.deleteItemAsync(key);
  }
  mem.delete(key);
}
