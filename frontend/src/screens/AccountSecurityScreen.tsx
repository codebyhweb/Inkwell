import React, { useCallback, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  Pressable,
  ScrollView,
  StyleSheet,
  Switch,
  Text,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useFocusEffect } from '@react-navigation/native';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { useTheme } from '../theme/ThemeContext';
import { useToast } from '../toast/ToastContext';
import { useAuth } from '../auth/AuthContext';
import {
  changePassword,
  deactivateAccount,
  fetchAccountSettings,
  requestAccountDeletion,
  resendVerification,
  saveAccountSettings,
  type AccountSettings,
} from '../services/api';
import { FormInput } from '../components/FormInput';
import { ChevronLeftIcon } from '../components/Icon';
import type { RootStackParamList } from '../navigation/types';

type Props = NativeStackScreenProps<RootStackParamList, 'AccountSecurity'>;

type ToggleKey = 'notify_new_chapters' | 'notify_follows' | 'notify_achievements' | 'privacy_public_profile' | 'privacy_show_reading';

const TOGGLES: { section: string; key: ToggleKey; label: string; hint: string }[] = [
  { section: 'Notifications', key: 'notify_new_chapters', label: 'New chapters', hint: 'When a story you follow updates' },
  { section: 'Notifications', key: 'notify_follows', label: 'New followers', hint: 'When someone starts following you' },
  { section: 'Notifications', key: 'notify_achievements', label: 'Achievements', hint: 'Badges and reading milestones' },
  { section: 'Privacy', key: 'privacy_public_profile', label: 'Public profile', hint: 'Let others find your profile' },
  { section: 'Privacy', key: 'privacy_show_reading', label: 'Share reading activity', hint: 'Show what you are reading' },
];

export function AccountSecurityScreen({ navigation }: Props) {
  const { colors, fonts } = useTheme();
  const { showToast } = useToast();
  const { signOut } = useAuth();

  const [settings, setSettings] = useState<AccountSettings | null>(null);
  const [savingKey, setSavingKey] = useState<string | null>(null);
  const [resending, setResending] = useState(false);

  const [currentPassword, setCurrentPassword] = useState('');
  const [newPassword, setNewPassword] = useState('');
  const [changing, setChanging] = useState(false);

  const load = useCallback(async () => {
    try {
      const res = await fetchAccountSettings();
      setSettings(res.data);
    } catch {
      setSettings(null);
    }
  }, []);

  useFocusEffect(
    useCallback(() => {
      load();
    }, [load]),
  );

  const toggle = async (key: ToggleKey, value: boolean) => {
    if (!settings || savingKey) {
      return;
    }
    const previous = settings;
    setSettings({ ...settings, [key]: value } as AccountSettings);
    setSavingKey(key);
    try {
      const res = await saveAccountSettings({ [key]: value });
      setSettings(res.data);
    } catch {
      setSettings(previous);
      showToast('Could not save that preference', 'error');
    } finally {
      setSavingKey(null);
    }
  };

  const resend = async () => {
    if (resending) {
      return;
    }
    setResending(true);
    try {
      await resendVerification();
      showToast('Verification email sent', 'success');
    } catch (e) {
      showToast(e instanceof Error ? e.message : 'Could not send the email', 'error');
    } finally {
      setResending(false);
    }
  };

  const submitPassword = async () => {
    if (changing) {
      return;
    }
    if (newPassword.length < 8) {
      showToast('Password must be at least 8 characters.', 'error');
      return;
    }
    setChanging(true);
    try {
      await changePassword(currentPassword, newPassword);
      setCurrentPassword('');
      setNewPassword('');
      showToast('Password updated', 'success');
    } catch (e) {
      showToast(e instanceof Error ? e.message : 'Could not change your password', 'error');
    } finally {
      setChanging(false);
    }
  };

  const confirmDeactivate = () => {
    Alert.alert(
      'Deactivate account?',
      'You will be signed out and cannot sign in until your account is restored.',
      [
        { text: 'Cancel', style: 'cancel' },
        {
          text: 'Deactivate',
          style: 'destructive',
          onPress: async () => {
            try {
              await deactivateAccount();
              await signOut();
              navigation.reset({ index: 0, routes: [{ name: 'Onboarding' }] });
            } catch {
              showToast('Could not deactivate your account', 'error');
            }
          },
        },
      ],
    );
  };

  const confirmDelete = () => {
    Alert.alert(
      'Request account deletion?',
      'Your account will be scheduled for permanent deletion and you will be signed out.',
      [
        { text: 'Cancel', style: 'cancel' },
        {
          text: 'Request deletion',
          style: 'destructive',
          onPress: async () => {
            try {
              await requestAccountDeletion();
              await signOut();
              navigation.reset({ index: 0, routes: [{ name: 'Onboarding' }] });
            } catch {
              showToast('Could not submit your request', 'error');
            }
          },
        },
      ],
    );
  };

  const sections = ['Notifications', 'Privacy'];

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.bg }]} edges={['top', 'bottom']}>
      <View style={styles.topBar}>
        <Pressable style={styles.backBtn} onPress={() => navigation.goBack()}>
          <ChevronLeftIcon size={24} color={colors.text} />
        </Pressable>
        <Text style={[styles.topTitle, { color: colors.text, fontFamily: fonts.bodySemi }]}>Account</Text>
        <View style={styles.backBtn} />
      </View>

      {settings === null ? (
        <View style={styles.center}>
          <ActivityIndicator size="large" color={colors.purple} />
        </View>
      ) : (
        <ScrollView showsVerticalScrollIndicator={false} contentContainerStyle={styles.content}>
          {!settings.email_verified && (
            <View style={[styles.verifyCard, { backgroundColor: colors.chip, borderColor: colors.border }]}>
              <Text style={[styles.verifyTitle, { color: colors.text, fontFamily: fonts.bodySemi }]}>
                Verify your email
              </Text>
              <Text style={[styles.verifyBody, { color: colors.muted, fontFamily: fonts.body }]}>
                We sent a verification link to your inbox. Verifying keeps your account secure.
              </Text>
              <Pressable style={[styles.resendBtn, { borderColor: colors.purple }]} onPress={resend} disabled={resending}>
                <Text style={[styles.resendText, { color: colors.purple, fontFamily: fonts.bodySemi }]}>
                  {resending ? 'Sending…' : 'Resend verification email'}
                </Text>
              </Pressable>
            </View>
          )}

          {sections.map((section) => (
            <View key={section} style={styles.section}>
              <Text style={[styles.sectionTitle, { color: colors.muted, fontFamily: fonts.bodySemi }]}>
                {section.toUpperCase()}
              </Text>
              <View style={[styles.card, { backgroundColor: colors.card, borderColor: colors.border }]}>
                {TOGGLES.filter((t) => t.section === section).map((t, i) => (
                  <View
                    key={t.key}
                    style={[
                      styles.row,
                      i > 0 && { borderTopWidth: 1, borderTopColor: colors.divider },
                    ]}
                  >
                    <View style={styles.rowText}>
                      <Text style={[styles.rowLabel, { color: colors.text, fontFamily: fonts.bodyMedium }]}>
                        {t.label}
                      </Text>
                      <Text style={[styles.rowHint, { color: colors.muted, fontFamily: fonts.body }]}>{t.hint}</Text>
                    </View>
                    <Switch
                      value={settings[t.key]}
                      onValueChange={(v) => toggle(t.key, v)}
                      disabled={savingKey === t.key}
                      trackColor={{ true: colors.purple, false: colors.border }}
                    />
                  </View>
                ))}
              </View>
            </View>
          ))}

          <View style={styles.section}>
            <Text style={[styles.sectionTitle, { color: colors.muted, fontFamily: fonts.bodySemi }]}>
              CHANGE PASSWORD
            </Text>
            <View style={styles.form}>
              <FormInput
                label="Current password"
                value={currentPassword}
                onChangeText={setCurrentPassword}
                placeholder="••••••••"
                secureTextEntry
              />
              <FormInput
                label="New password"
                value={newPassword}
                onChangeText={setNewPassword}
                placeholder="At least 8 characters"
                secureTextEntry
              />
              <Pressable
                style={[styles.primary, { backgroundColor: colors.purple, opacity: changing ? 0.6 : 1 }]}
                onPress={submitPassword}
                disabled={changing}
              >
                <Text style={[styles.primaryText, { color: colors.onPrimary, fontFamily: fonts.bodySemi }]}>
                  {changing ? 'Updating…' : 'Update password'}
                </Text>
              </Pressable>
            </View>
          </View>

          <Pressable
            style={[styles.linkRow, { borderColor: colors.border, backgroundColor: colors.card }]}
            onPress={() => navigation.navigate('BlockedUsers')}
          >
            <Text style={[styles.linkText, { color: colors.text, fontFamily: fonts.bodyMedium }]}>Blocked users</Text>
          </Pressable>

          <View style={styles.section}>
            <Text style={[styles.sectionTitle, { color: colors.muted, fontFamily: fonts.bodySemi }]}>DANGER ZONE</Text>
            <Pressable
              style={[styles.dangerBtn, { borderColor: colors.border, backgroundColor: colors.card }]}
              onPress={confirmDeactivate}
            >
              <Text style={[styles.dangerText, { color: colors.text, fontFamily: fonts.bodyMedium }]}>
                Deactivate account
              </Text>
            </Pressable>
            <Pressable
              style={[styles.dangerBtn, { borderColor: '#E4C4C0', backgroundColor: colors.card, marginTop: 10 }]}
              onPress={confirmDelete}
            >
              <Text style={[styles.dangerText, { color: '#B3261E', fontFamily: fonts.bodyMedium }]}>
                Request account deletion
              </Text>
            </Pressable>
          </View>
        </ScrollView>
      )}
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  topBar: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 12,
    paddingVertical: 6,
  },
  backBtn: { width: 40, height: 40, alignItems: 'center', justifyContent: 'center' },
  topTitle: { fontSize: 16 },
  content: { paddingHorizontal: 20, paddingBottom: 44 },
  verifyCard: { borderWidth: 1, borderRadius: 16, padding: 16, marginBottom: 8, gap: 8 },
  verifyTitle: { fontSize: 14 },
  verifyBody: { fontSize: 12.5, lineHeight: 19 },
  resendBtn: { borderWidth: 1, borderRadius: 10, paddingVertical: 9, alignItems: 'center', marginTop: 4 },
  resendText: { fontSize: 12.5 },
  section: { marginTop: 22 },
  sectionTitle: { fontSize: 10.5, letterSpacing: 1, marginBottom: 8, marginLeft: 4 },
  card: { borderWidth: 1, borderRadius: 16, overflow: 'hidden' },
  row: { flexDirection: 'row', alignItems: 'center', gap: 12, paddingHorizontal: 16, paddingVertical: 14 },
  rowText: { flex: 1 },
  rowLabel: { fontSize: 14 },
  rowHint: { fontSize: 11.5, marginTop: 2 },
  form: { gap: 4 },
  primary: { height: 50, borderRadius: 12, alignItems: 'center', justifyContent: 'center', marginTop: 8 },
  primaryText: { fontSize: 14 },
  linkRow: { borderWidth: 1, borderRadius: 14, padding: 16, marginTop: 22 },
  linkText: { fontSize: 14 },
  dangerBtn: { borderWidth: 1, borderRadius: 14, padding: 16 },
  dangerText: { fontSize: 14 },
});
