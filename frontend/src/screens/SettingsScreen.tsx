import React, { useState } from 'react';
import { Pressable, ScrollView, StyleSheet, Switch, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { useTheme } from '../theme/ThemeContext';
import { useAuth } from '../auth/AuthContext';
import { useToast } from '../toast/ToastContext';
import {
  BellIcon,
  BookIcon,
  ChevronLeftIcon,
  ChevronRightIcon,
  CrownIcon,
  DownloadIcon,
  InfoIcon,
  MoonIcon,
  ProfileIcon,
  SettingsIcon,
  SunIcon,
} from '../components/Icon';
import type { ReaderAccount } from '../services/api';
import type { RootStackParamList } from '../navigation/types';

type Props = NativeStackScreenProps<RootStackParamList, 'Settings'>;

export function SettingsScreen({ navigation }: Props) {
  const { colors, fonts, isDark, toggle } = useTheme();
  const { account, signOut } = useAuth();
  const { showToast } = useToast();
  const [downloads, setDownloads] = useState(false);
  const [notifications, setNotifications] = useState(true);

  const reader = account as ReaderAccount | null;
  const initial = (reader?.username ?? 'R').charAt(0).toUpperCase();

  const signOutHandler = async () => {
    await signOut();
    showToast('You have been signed out.', 'info');
    navigation.navigate('Onboarding');
  };

  const switchProps = {
    trackColor: { true: colors.purple, false: colors.border } as const,
    thumbColor: colors.onPrimary,
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.bg }]} edges={['top', 'bottom']}>
      <View style={styles.topBar}>
        <Pressable style={styles.topBtn} onPress={() => navigation.goBack()}>
          <ChevronLeftIcon size={24} color={colors.text} />
        </Pressable>
        <Text style={[styles.topTitle, { color: colors.text, fontFamily: fonts.bodySemi }]}>Settings</Text>
        <View style={styles.topBtn} />
      </View>

      <ScrollView showsVerticalScrollIndicator={false} contentContainerStyle={styles.content}>

        {/* Appearance */}
        <Text style={[styles.groupTitle, { color: colors.muted, fontFamily: fonts.bodySemi }]}>Appearance</Text>
        <View style={[styles.card, { backgroundColor: colors.card, borderColor: colors.border }]}>
          <Row
            icon={isDark ? <SunIcon size={18} color={colors.text} /> : <MoonIcon size={18} color={colors.text} />}
            label="Dark mode"
            right={<Switch value={isDark} onValueChange={toggle} {...switchProps} />}
          />
        </View>

        {/* Reading */}
        <Text style={[styles.groupTitle, { color: colors.muted, fontFamily: fonts.bodySemi }]}>Reading</Text>
        <View style={[styles.card, { backgroundColor: colors.card, borderColor: colors.border }]}>
          <Row
            icon={<BookIcon size={18} color={colors.text} />}
            label="Reading preferences"
            onPress={() => showToast('Reading preferences coming soon', 'info')}
          />
          <Row
            icon={<DownloadIcon size={18} color={colors.text} />}
            label="Offline downloads"
            right={<Switch value={downloads} onValueChange={setDownloads} {...switchProps} />}
            last
          />
        </View>

        {/* Notifications */}
        <Text style={[styles.groupTitle, { color: colors.muted, fontFamily: fonts.bodySemi }]}>Account</Text>
        <View style={[styles.card, { backgroundColor: colors.card, borderColor: colors.border }]}>
          <Row
            icon={<ProfileIcon size={18} color={colors.text} />}
            label="Account & security"
            onPress={() => navigation.navigate('AccountSecurity')}
          />
          <Row
            icon={<BellIcon size={18} color={colors.text} />}
            label="Push notifications"
            right={<Switch value={notifications} onValueChange={setNotifications} {...switchProps} />}
            last
          />
        </View>

        {/* Support */}
        <Text style={[styles.groupTitle, { color: colors.muted, fontFamily: fonts.bodySemi }]}>Support</Text>
        <View style={[styles.card, { backgroundColor: colors.card, borderColor: colors.border }]}>
          <Row
            icon={<CrownIcon size={18} color={colors.purple} />}
            label="Go Premium"
            onPress={() => navigation.navigate('Premium')}
          />
          <Row
            icon={<InfoIcon size={18} color={colors.text} />}
            label="Help & Support"
            onPress={() => showToast('Help center coming soon', 'info')}
          />
          <Row
            icon={<SettingsIcon size={18} color={colors.text} />}
            label="About"
            onPress={() => showToast('Inkwell v1.0.0', 'info')}
            last
          />
        </View>

        <Pressable style={[styles.signOut, { backgroundColor: colors.card, borderColor: colors.border }]} onPress={signOutHandler}>
          <Text style={[styles.signOutText, { color: colors.coral, fontFamily: fonts.bodySemi }]}>Sign out</Text>
        </Pressable>
      </ScrollView>
    </SafeAreaView>
  );
}

function Row({
  icon,
  label,
  right,
  onPress,
  last,
}: {
  icon?: React.ReactNode;
  label: string;
  right?: React.ReactNode;
  onPress?: () => void;
  last?: boolean;
}) {
  const { colors, fonts } = useTheme();
  return (
    <Pressable
      style={[styles.row, !last && { borderBottomWidth: 1, borderBottomColor: colors.divider }]}
      onPress={onPress}
    >
      {icon ? <View style={styles.rowIcon}>{icon}</View> : null}
      <Text style={[styles.rowTitle, { color: colors.text, fontFamily: fonts.bodyMedium }]}>{label}</Text>
      <View style={styles.rowRight}>{right ?? <ChevronRightIcon size={18} color={colors.muted} />}</View>
    </Pressable>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  topBar: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 12,
    paddingVertical: 8,
  },
  topBtn: { width: 40, height: 40, alignItems: 'center', justifyContent: 'center' },
  topTitle: { fontSize: 15 },
  content: { paddingHorizontal: 22, paddingBottom: 40, paddingTop: 8 },
  card: {
    borderRadius: 18,
    borderWidth: 1,
    overflow: 'hidden',
    marginBottom: 6,
  },
  avatar: {
    width: 52,
    height: 52,
    borderRadius: 26,
    alignItems: 'center',
    justifyContent: 'center',
  },
  avatarText: { color: '#fff', fontSize: 22 },
  accountInfo: { flex: 1, gap: 2 },
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    paddingHorizontal: 16,
    paddingVertical: 14,
  },
  rowIcon: { width: 22, alignItems: 'center' },
  rowTitle: { flex: 1, fontSize: 14 },
  rowSub: { fontSize: 12 },
  rowRight: {},
  groupTitle: {
    fontSize: 12,
    textTransform: 'uppercase',
    letterSpacing: 0.8,
    marginTop: 18,
    marginBottom: 8,
    marginLeft: 4,
  },
  signOut: {
    marginTop: 24,
    height: 52,
    borderRadius: 16,
    borderWidth: 1,
    alignItems: 'center',
    justifyContent: 'center',
  },
  signOutText: { fontSize: 15 },
});
