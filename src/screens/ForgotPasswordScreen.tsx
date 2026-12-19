import React, { useState } from 'react';
import {
  ActivityIndicator,
  KeyboardAvoidingView,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { useTheme } from '../theme/ThemeContext';
import { useToast } from '../toast/ToastContext';
import { forgotPassword, resetPassword } from '../services/api';
import { FormInput } from '../components/FormInput';
import { ChevronLeftIcon } from '../components/Icon';
import type { RootStackParamList } from '../navigation/types';

type Props = NativeStackScreenProps<RootStackParamList, 'ForgotPassword'>;

export function ForgotPasswordScreen({ navigation }: Props) {
  const { colors, fonts } = useTheme();
  const { showToast } = useToast();

  const [email, setEmail] = useState('');
  const [sent, setSent] = useState(false);
  const [loading, setLoading] = useState(false);

  const [token, setToken] = useState('');
  const [password, setPassword] = useState('');
  const [confirm, setConfirm] = useState('');
  const [resetting, setResetting] = useState(false);

  const requestReset = async () => {
    if (!email.trim()) {
      showToast('Enter the email for your account.', 'error');
      return;
    }
    setLoading(true);
    try {
      await forgotPassword(email.trim());
      setSent(true);
      showToast('Check your inbox for the reset link.', 'success');
    } catch (e) {
      showToast(e instanceof Error ? e.message : 'Could not send the reset email.', 'error');
    } finally {
      setLoading(false);
    }
  };

  const submitReset = async () => {
    if (!token.trim()) {
      showToast('Paste the code from your email.', 'error');
      return;
    }
    if (password.length < 8) {
      showToast('Password must be at least 8 characters.', 'error');
      return;
    }
    if (password !== confirm) {
      showToast('Passwords do not match.', 'error');
      return;
    }
    setResetting(true);
    try {
      await resetPassword(token.trim(), password);
      showToast('Password changed. Please sign in.', 'success');
      navigation.replace('Login');
    } catch (e) {
      showToast(e instanceof Error ? e.message : 'Could not reset your password.', 'error');
    } finally {
      setResetting(false);
    }
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.bg }]} edges={['top', 'bottom']}>
      <KeyboardAvoidingView style={styles.flex} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
        <View style={styles.topBar}>
          <Pressable style={styles.backBtn} onPress={() => navigation.goBack()}>
            <ChevronLeftIcon size={24} color={colors.text} />
          </Pressable>
          <Text style={[styles.topTitle, { color: colors.text, fontFamily: fonts.bodySemi }]}>Reset password</Text>
          <View style={styles.backBtn} />
        </View>

        <ScrollView
          contentContainerStyle={styles.content}
          keyboardShouldPersistTaps="handled"
          showsVerticalScrollIndicator={false}
        >
          <Text style={[styles.heading, { color: colors.text, fontFamily: fonts.heading }]}>
            {sent ? 'Enter your reset code' : 'Forgot your password?'}
          </Text>
          <Text style={[styles.sub, { color: colors.muted, fontFamily: fonts.body }]}>
            {sent
              ? 'We emailed you a reset code. Paste it below with your new password.'
              : 'Enter the email on your account and we will send you a reset link.'}
          </Text>

          <View style={styles.form}>
            <FormInput
              label="Email"
              value={email}
              onChangeText={setEmail}
              placeholder="you@example.com"
              keyboardType="email-address"
              autoCapitalize="none"
              textContentType="emailAddress"
            />

            {sent && (
              <>
                <FormInput
                  label="Reset code"
                  value={token}
                  onChangeText={setToken}
                  placeholder="Paste the code from the email"
                  autoCapitalize="none"
                />
                <FormInput
                  label="New password"
                  value={password}
                  onChangeText={setPassword}
                  placeholder="At least 8 characters"
                  secureTextEntry
                />
                <FormInput
                  label="Confirm new password"
                  value={confirm}
                  onChangeText={setConfirm}
                  placeholder="Repeat your password"
                  secureTextEntry
                />
              </>
            )}
          </View>

          <Pressable
            style={[styles.primary, { backgroundColor: colors.purple }]}
            onPress={sent ? submitReset : requestReset}
            disabled={loading || resetting}
          >
            {loading || resetting ? (
              <ActivityIndicator color={colors.onPrimary} />
            ) : (
              <Text style={[styles.primaryText, { color: colors.onPrimary, fontFamily: fonts.headingSemi }]}>
                {sent ? 'Change password' : 'Send reset link'}
              </Text>
            )}
          </Pressable>

          {sent && (
            <Pressable style={styles.secondary} onPress={() => setSent(false)}>
              <Text style={[styles.secondaryText, { color: colors.purple, fontFamily: fonts.bodySemi }]}>
                Use a different email
              </Text>
            </Pressable>
          )}
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  flex: { flex: 1 },
  topBar: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 16,
    paddingVertical: 8,
  },
  backBtn: { width: 40, height: 40, alignItems: 'center', justifyContent: 'center' },
  topTitle: { fontSize: 16 },
  content: { paddingHorizontal: 24, paddingTop: 20, paddingBottom: 40 },
  heading: { fontSize: 24, marginBottom: 8 },
  sub: { fontSize: 14, lineHeight: 21, marginBottom: 24 },
  form: { marginBottom: 8 },
  primary: { height: 54, borderRadius: 14, alignItems: 'center', justifyContent: 'center' },
  primaryText: { fontSize: 15 },
  secondary: { alignItems: 'center', paddingVertical: 16 },
  secondaryText: { fontSize: 13 },
});
