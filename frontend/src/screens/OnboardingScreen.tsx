import React from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { useTheme } from '../theme/ThemeContext';
import { BookCover } from '../components/BookCover';
import { MoonIcon, SunIcon } from '../components/Icon';
import type { RootStackParamList } from '../navigation/types';

type Props = NativeStackScreenProps<RootStackParamList, 'Onboarding'>;

export function OnboardingScreen({ navigation }: Props) {
  const { colors, fonts, isDark, toggle } = useTheme();
  const goLogin = () => navigation.navigate('Login');
  const goRegister = () => navigation.navigate('Register');

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.bg }]}>
      <View style={styles.topBar}>
        <Pressable
          onPress={toggle}
          style={[styles.themePill, { backgroundColor: colors.card, borderColor: colors.border }]}
        >
          {isDark ? (
            <SunIcon size={15} color={colors.text} />
          ) : (
            <MoonIcon size={15} color={colors.text} />
          )}
          <Text style={[styles.themeText, { color: colors.text, fontFamily: fonts.bodySemi }]}>
            {isDark ? 'Light mode' : 'Dark mode'}
          </Text>
        </Pressable>
      </View>

      <View style={styles.body}>
        <BookCover
          variant="purple"
          title={'Every world\nbegins on\na page.'}
          width={150}
          height={200}
          rounded={20}
          floating
        />
        <Text style={[styles.heading, { color: colors.text, fontFamily: fonts.heading }]}>
          Welcome to Readora
        </Text>
        <Text style={[styles.tagline, { color: colors.muted, fontFamily: fonts.body }]}>
          Millions of stories. One cozy place to read, discover and write. Your next
          favorite is waiting.
        </Text>
      </View>

      <View style={styles.actions}>
        <Pressable style={[styles.primary, { backgroundColor: colors.purple }]} onPress={goRegister}>
          <Text style={[styles.primaryText, { color: colors.onPrimary, fontFamily: fonts.headingSemi }]}>
            Get Started
          </Text>
        </Pressable>
        <Pressable style={[styles.secondary, { borderColor: colors.border }]} onPress={goLogin}>
          <Text style={[styles.secondaryText, { color: colors.text, fontFamily: fonts.bodySemi }]}>
            I already have an account
          </Text>
        </Pressable>
      </View>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: {
    flex: 1,
  },
  topBar: {
    paddingHorizontal: 22,
    paddingTop: 12,
    alignItems: 'flex-end',
  },
  themePill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    borderWidth: 1,
    borderRadius: 999,
    paddingHorizontal: 16,
    paddingVertical: 9,
  },
  themeText: {
    fontSize: 13,
  },
  body: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    gap: 26,
    paddingHorizontal: 32,
    textAlign: 'center',
  },
  heading: {
    fontSize: 30,
    letterSpacing: -0.5,
    textAlign: 'center',
  },
  tagline: {
    fontSize: 15,
    lineHeight: 24,
    textAlign: 'center',
    maxWidth: 300,
  },
  actions: {
    gap: 12,
    paddingHorizontal: 24,
    paddingBottom: 28,
  },
  primary: {
    height: 54,
    borderRadius: 12,
    alignItems: 'center',
    justifyContent: 'center',
    shadowColor: '#6F4E37',
    shadowOpacity: 0.35,
    shadowRadius: 16,
    shadowOffset: { width: 0, height: 8 },
    elevation: 6,
  },
  primaryText: {
    fontSize: 16,
  },
  secondary: {
    height: 54,
    borderRadius: 12,
    borderWidth: 1.5,
    alignItems: 'center',
    justifyContent: 'center',
  },
  secondaryText: {
    fontSize: 15,
  },
});
