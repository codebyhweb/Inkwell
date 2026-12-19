import React, { useCallback, useEffect, useState } from 'react';
import { ActivityIndicator, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { useTheme } from '../theme/ThemeContext';
import { useToast } from '../toast/ToastContext';
import { BookIcon } from '../components/Icon';
import { fetchInterests, saveInterests, type InterestCategory } from '../services/api';
import type { RootStackParamList } from '../navigation/types';

type Props = NativeStackScreenProps<RootStackParamList, 'Interests'>;

export function InterestsScreen({ navigation }: Props) {
  const { colors, fonts } = useTheme();
  const { showToast } = useToast();

  const [categories, setCategories] = useState<InterestCategory[]>([]);
  const [selected, setSelected] = useState<Set<number>>(new Set());
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);

  const load = useCallback(async () => {
    try {
      const res = await fetchInterests();
      setCategories(res.data.categories);
      setSelected(new Set(res.data.categories.filter((c) => c.selected).map((c) => c.id)));
    } catch {
      showToast('Could not load genres', 'error');
    } finally {
      setLoading(false);
    }
  }, [showToast]);

  useEffect(() => {
    load();
  }, [load]);

  const toggle = (id: number) => {
    setSelected((prev) => {
      const next = new Set(prev);
      if (next.has(id)) {
        next.delete(id);
      } else {
        next.add(id);
      }
      return next;
    });
  };

  const continueToApp = () => {
    navigation.replace('Main');
  };

  const save = async () => {
    setSaving(true);
    try {
      await saveInterests(Array.from(selected));
      showToast('Preferences saved — enjoy your feed!', 'success');
      continueToApp();
    } catch {
      showToast('Could not save preferences', 'error');
      setSaving(false);
    }
  };

  if (loading) {
    return (
      <SafeAreaView style={[styles.center, { backgroundColor: colors.bg }]}>
        <ActivityIndicator size="large" color={colors.purple} />
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.bg }]} edges={['top', 'bottom']}>
      <ScrollView contentContainerStyle={styles.content} showsVerticalScrollIndicator={false}>
        <View style={[styles.iconCircle, { backgroundColor: colors.chip }]}>
          <BookIcon size={26} color={colors.purple} />
        </View>
        <Text style={[styles.heading, { color: colors.text, fontFamily: fonts.heading }]}>
          What do you love to read?
        </Text>
        <Text style={[styles.sub, { color: colors.muted, fontFamily: fonts.body }]}>
          Pick your favorite genres — we’ll use them to recommend stories just for you.
        </Text>

        <View style={styles.grid}>
          {categories.map((c) => {
            const active = selected.has(c.id);
            return (
              <Pressable
                key={c.uuid}
                onPress={() => toggle(c.id)}
                style={[
                  styles.chip,
                  {
                    backgroundColor: active ? colors.purple : colors.card,
                    borderColor: active ? colors.purple : colors.border,
                  },
                ]}
              >
                <Text
                  style={[
                    styles.chipText,
                    { color: active ? colors.onPrimary : colors.text, fontFamily: fonts.bodySemi },
                  ]}
                >
                  {c.name}
                </Text>
              </Pressable>
            );
          })}
        </View>
      </ScrollView>

      <View style={styles.footer}>
        <Pressable style={[styles.skip, { borderColor: colors.border }]} onPress={continueToApp}>
          <Text style={[styles.skipText, { color: colors.muted, fontFamily: fonts.bodyMedium }]}>Skip</Text>
        </Pressable>
        <Pressable
          style={[styles.primary, { backgroundColor: colors.purple }]}
          onPress={save}
          disabled={saving}
        >
          {saving ? (
            <ActivityIndicator color={colors.onPrimary} />
          ) : (
            <Text style={[styles.primaryText, { color: colors.onPrimary, fontFamily: fonts.headingSemi }]}>
              Continue
            </Text>
          )}
        </Pressable>
      </View>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  content: { paddingHorizontal: 22, paddingTop: 40, paddingBottom: 24, alignItems: 'center' },
  iconCircle: {
    width: 64,
    height: 64,
    borderRadius: 22,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 16,
  },
  heading: { fontSize: 26, textAlign: 'center' },
  sub: { fontSize: 14, textAlign: 'center', marginTop: 8, marginBottom: 28, lineHeight: 21 },
  grid: { flexDirection: 'row', flexWrap: 'wrap', gap: 10 },
  chip: {
    paddingHorizontal: 16,
    paddingVertical: 12,
    borderRadius: 999,
    borderWidth: 1,
  },
  chipText: { fontSize: 14 },
  footer: {
    flexDirection: 'row',
    gap: 12,
    paddingHorizontal: 22,
    paddingTop: 10,
    paddingBottom: 20,
  },
  skip: {
    height: 52,
    paddingHorizontal: 24,
    borderRadius: 13,
    borderWidth: 1.5,
    alignItems: 'center',
    justifyContent: 'center',
  },
  skipText: { fontSize: 15 },
  primary: {
    flex: 1,
    height: 52,
    borderRadius: 13,
    alignItems: 'center',
    justifyContent: 'center',
  },
  primaryText: { fontSize: 16 },
});
