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
import { useAuth } from '../auth/AuthContext';
import { useToast } from '../toast/ToastContext';
import { register as apiRegister } from '../services/api';
import { FormInput } from '../components/FormInput';
import { ChevronLeftIcon } from '../components/Icon';
import type { RootStackParamList } from '../navigation/types';

type Props = NativeStackScreenProps<RootStackParamList, 'Register'>;

export function RegisterScreen({ navigation }: Props) {
  const { colors, fonts } = useTheme();
  const { signIn } = useAuth();
  const { showToast } = useToast();

  const [username, setUsername] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [loading, setLoading] = useState(false);

  const submit = async () => {
    if (!username.trim()) {
      showToast('Please choose a username.', 'error');
      return;
    }
    if (!email.trim() || !password) {
      showToast('Please fill in your email and password.', 'error');
      return;
    }
    if (password.length < 8) {
      showToast('Password must be at least 8 characters.', 'error');
      return;
    }

    setLoading(true);
    try {
      const res = await apiRegister({
        type: 'reader',
        username: username.trim(),
        email: email.trim(),
        password,
      });
      await signIn(res.data);
      showToast('Account created — welcome to Inkwell!', 'success');
      navigation.replace('Interests');
    } catch (e) {
      showToast(e instanceof Error ? e.message : 'Something went wrong. Please try again.', 'error');
    } finally {
      setLoading(false);
    }
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.bg }]} edges={['top', 'bottom']}>
      <KeyboardAvoidingView
        style={styles.flex}
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        <View style={styles.topBar}>
          <Pressable style={styles.backBtn} onPress={() => navigation.goBack()}>
            <ChevronLeftIcon size={24} color={colors.text} />
          </Pressable>
          <Text style={[styles.topTitle, { color: colors.text, fontFamily: fonts.bodySemi }]}>Create account</Text>
          <View style={styles.backBtn} />
        </View>

        <ScrollView
          contentContainerStyle={styles.content}
          keyboardShouldPersistTaps="handled"
          showsVerticalScrollIndicator={false}
        >
          <Text style={[styles.heading, { color: colors.text, fontFamily: fonts.heading }]}>Join Inkwell</Text>
          <Text style={[styles.sub, { color: colors.muted, fontFamily: fonts.body }]}>
            Start reading your next favorite story today.
          </Text>

          <View style={styles.form}>
            <FormInput
              label="Username"
              value={username}
              onChangeText={setUsername}
              placeholder="bookworm_amy"
              autoCapitalize="none"
              textContentType="username"
            />
            <FormInput
              label="Email"
              value={email}
              onChangeText={setEmail}
              placeholder="you@example.com"
              keyboardType="email-address"
              autoCapitalize="none"
              textContentType="emailAddress"
            />
            <FormInput
              label="Password"
              value={password}
              onChangeText={setPassword}
              placeholder="At least 8 characters"
              secureTextEntry
              textContentType="newPassword"
            />
          </View>

          <Pressable
            style={[styles.primary, { backgroundColor: colors.purple }]}
            onPress={submit}
            disabled={loading}
          >
            {loading ? (
              <ActivityIndicator color={colors.onPrimary} />
            ) : (
              <Text style={[styles.primaryText, { color: colors.onPrimary, fontFamily: fonts.headingSemi }]}>
                Create Account
              </Text>
            )}
          </Pressable>

          <View style={styles.footer}>
            <Text style={[styles.footerText, { color: colors.muted, fontFamily: fonts.body }]}>
              Already have an account?
            </Text>
            <Pressable onPress={() => navigation.replace('Login')}>
              <Text style={[styles.footerLink, { color: colors.purple, fontFamily: fonts.bodySemi }]}>
                {' '}Sign in
              </Text>
            </Pressable>
          </View>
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
    paddingHorizontal: 12,
    paddingVertical: 8,
  },
  backBtn: { width: 40, height: 40, alignItems: 'center', justifyContent: 'center' },
  topTitle: { fontSize: 15 },
  content: { paddingHorizontal: 24, paddingTop: 12, paddingBottom: 32 },
  heading: { fontSize: 28, textAlign: 'center' },
  sub: { fontSize: 14, textAlign: 'center', marginTop: 6, marginBottom: 24 },
  form: { gap: 16 },
  error: { fontSize: 13, marginTop: 14, textAlign: 'center' },
  primary: {
    height: 54,
    borderRadius: 13,
    alignItems: 'center',
    justifyContent: 'center',
    marginTop: 24,
    shadowColor: '#6F4E37',
    shadowOpacity: 0.3,
    shadowRadius: 14,
    shadowOffset: { width: 0, height: 8 },
    elevation: 5,
  },
  primaryText: { fontSize: 16 },
  footer: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    marginTop: 22,
  },
  footerText: { fontSize: 14 },
  footerLink: { fontSize: 14 },
});
