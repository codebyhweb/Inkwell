import React, { useCallback, useState } from 'react';
import { ActivityIndicator, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useFocusEffect } from '@react-navigation/native';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { useTheme } from '../theme/ThemeContext';
import { CheckIcon, ChevronLeftIcon, CrownIcon } from '../components/Icon';
import { fetchPublicSettings } from '../services/api';
import type { RootStackParamList } from '../navigation/types';

type Props = NativeStackScreenProps<RootStackParamList, 'Premium'>;

const PERKS = [
  'Early access to selected chapters',
  'Advanced reading statistics',
  'Larger offline chapter cache',
  'Custom reader themes',
  'Priority support',
];

export function PremiumScreen({ navigation }: Props) {
  const { colors, fonts } = useTheme();
  const [available, setAvailable] = useState(false);
  const [loading, setLoading] = useState(true);

  useFocusEffect(
    useCallback(() => {
      let cancelled = false;
      fetchPublicSettings()
        .then((res) => {
          if (cancelled) return;
          const v = res.data?.monetization_enabled;
          setAvailable(v === true || v === '1' || v === 1);
        })
        .catch(() => {
          if (!cancelled) setAvailable(false);
        })
        .finally(() => {
          if (!cancelled) setLoading(false);
        });
      return () => {
        cancelled = true;
      };
    }, [])
  );

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.bg }]} edges={['top', 'bottom']}>
      <View style={styles.topBar}>
        <Pressable style={styles.iconBtn} onPress={() => navigation.goBack()}>
          <ChevronLeftIcon size={24} color={colors.text} />
        </Pressable>
        <Text style={[styles.topTitle, { color: colors.text, fontFamily: fonts.bodySemi }]}>Premium</Text>
        <View style={styles.iconBtn} />
      </View>

      <ScrollView showsVerticalScrollIndicator={false} contentContainerStyle={styles.content}>
        <View style={styles.hero}>
          <View style={[styles.crown, { backgroundColor: colors.purple }]}>
            <CrownIcon size={28} color="#fff" />
          </View>
          <Text style={[styles.heading, { color: colors.text, fontFamily: fonts.heading }]}>{available ? 'Go Premium' : 'Premium is not available yet'}</Text>
          <Text style={[styles.sub, { color: colors.muted, fontFamily: fonts.body }]}>
            {available
              ? 'Unlock the best of Readora, everywhere you read.'
              : 'Readora is free to read and free to publish. There is no paid tier and no billing is active.'}
          </Text>
        </View>

        {loading ? (
          <View style={styles.loading}>
            <ActivityIndicator color={colors.purple} />
          </View>
        ) : (
          <>
            <View style={[styles.perks, { backgroundColor: colors.card, borderColor: colors.border }]}>
              <Text style={[styles.perksTitle, { color: colors.muted, fontFamily: fonts.bodySemi }]}>
                {available ? 'WHAT YOU GET' : 'PLANNED FEATURES'}
              </Text>
              {PERKS.map((p) => (
                <View key={p} style={styles.perkRow}>
                  <View style={[styles.check, { backgroundColor: colors.success }]}>
                    <CheckIcon size={13} color="#fff" strokeWidth={3} />
                  </View>
                  <Text style={[styles.perkText, { color: colors.text, fontFamily: fonts.body }]}>{p}</Text>
                </View>
              ))}
            </View>

            {available ? (
              <>
                <View style={[styles.plans, { marginTop: 18 }]}>
                  <View style={[styles.plan, { backgroundColor: colors.card, borderColor: colors.purple }]}>
                    <Text style={[styles.planLabel, { color: colors.text, fontFamily: fonts.headingSemi }]}>Pricing</Text>
                    <Text style={[styles.planPrice, { color: colors.text, fontFamily: fonts.heading }]}>At checkout</Text>
                    <Text style={[styles.planNote, { color: colors.muted, fontFamily: fonts.body }]}>
                      The current price is shown before you confirm any payment.
                    </Text>
                  </View>
                </View>
                <Pressable style={[styles.subscribe, { backgroundColor: colors.purple }]}>
                  <Text style={[styles.subscribeText, { color: colors.onPrimary, fontFamily: fonts.headingSemi }]}>
                    Continue
                  </Text>
                </Pressable>
                <Pressable style={styles.restore} onPress={() => {}}>
                  <Text style={[styles.restoreText, { color: colors.muted, fontFamily: fonts.body }]}>Restore purchase</Text>
                </Pressable>
              </>
            ) : (
              <View style={[styles.notice, { backgroundColor: colors.card, borderColor: colors.border }]}>
                <Text style={[styles.noticeText, { color: colors.muted, fontFamily: fonts.body }]}>
                  Nothing on this screen can be purchased. If a third-party site claims to sell Readora Premium, it is not us.
                </Text>
              </View>
            )}
          </>
        )}
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: {
    flex: 1,
  },
  topBar: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 12,
    paddingVertical: 8,
  },
  iconBtn: {
    width: 40,
    height: 40,
    alignItems: 'center',
    justifyContent: 'center',
  },
  topTitle: {
    fontSize: 15,
  },
  content: {
    paddingHorizontal: 22,
    paddingBottom: 40,
  },
  hero: {
    alignItems: 'center',
    marginTop: 10,
    marginBottom: 24,
  },
  crown: {
    width: 60,
    height: 60,
    borderRadius: 20,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 14,
  },
  heading: {
    fontSize: 28,
  },
  sub: {
    fontSize: 14,
    marginTop: 6,
    textAlign: 'center',
    maxWidth: 280,
  },
  perks: {
    borderRadius: 18,
    borderWidth: 1,
    padding: 18,
    gap: 14,
  },
  perksTitle: {
    fontSize: 10,
    letterSpacing: 1.1,
    marginBottom: 2,
  },
  loading: {
    paddingVertical: 40,
    alignItems: 'center',
  },
  notice: {
    borderRadius: 16,
    borderWidth: 1,
    padding: 16,
    marginTop: 18,
  },
  noticeText: {
    fontSize: 13,
    lineHeight: 20,
  },
  perkRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  check: {
    width: 22,
    height: 22,
    borderRadius: 11,
    alignItems: 'center',
    justifyContent: 'center',
  },
  perkText: {
    fontSize: 14,
  },
  plans: {
    flexDirection: 'row',
    gap: 12,
    marginTop: 22,
  },
  plan: {
    flex: 1,
    borderRadius: 18,
    borderWidth: 1.5,
    padding: 16,
  },
  planLabel: {
    fontSize: 14,
  },
  planPrice: {
    fontSize: 24,
    marginTop: 12,
  },
  planNote: {
    fontSize: 11,
    marginTop: 4,
  },
  subscribe: {
    height: 54,
    borderRadius: 12,
    alignItems: 'center',
    justifyContent: 'center',
    marginTop: 24,
  },
  subscribeText: {
    fontSize: 16,
  },
  restore: {
    alignItems: 'center',
    paddingVertical: 16,
  },
  restoreText: {
    fontSize: 13,
  },
});
