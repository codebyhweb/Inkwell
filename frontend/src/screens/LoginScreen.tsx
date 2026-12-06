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
import { login as apiLogin } from '../services/api';
import { FormInput } from '../components/FormInput';
import { ChevronLeftIcon } from '../components/Icon';
import type { RootStackParamList } from '../navigation/types';

type Props = NativeStackScreenProps<RootStackParamList, 'Login'>;

export function LoginScreen({ navigation }: Props) {
  const { colors, fonts } = useTheme();
  const { signIn } = useAuth();
  const { showToast } = useToast();

  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [loading, setLoading] = useState(false);

  const submit = async () => {
    if (!email.trim() || !password) {
      showToast('Please enter your email and password.', 'error');
      return;
    }
    setLoading(true);
    try {
      const res = await apiLogin({ type: 'reader', email: email.trim(), password });
      await signIn(res.data);
      showToast('Welcome back!', 'success');
      navigation.replace('Main');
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
          <Text style={[styles.topTitle, { color: colors.text, fontFamily: fonts.bodySemi }]}>Sign in</Text>
          <View style={styles.backBtn} />
        </View>

        <ScrollView
          contentContainerStyle={styles.content}
          keyboardShouldPersistTaps="handled"
          showsVerticalScrollIndicator={false}
        >
          <View style={styles.brand}>
            <View style={[styles.logoBox, { backgroundColor: colors.purple }]}>
              <Text style={[styles.logoText, { fontFamily: fonts.heading }]}>R</Text>
            </View>
          </View>

          <Text style={[styles.heading, { color: colors.text, fontFamily: fonts.heading }]}>Welcome back</Text>
          <Text style={[styles.sub, { color: colors.muted, fontFamily: fonts.body }]}>
            Log in to pick up where you left off.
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
            <FormInput
              label="Password"
              value={password}
              onChangeText={setPassword}
              placeholder="••••••••"
              secureTextEntry
              textContentType="password"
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
                Sign In
              </Text>
            )}
          </Pressable>

          <View style={styles.footer}>
            <Text style={[styles.footerText, { color: colors.muted, fontFamily: fonts.body }]}>
              New to Inkwell?
            </Text>
            <Pressable onPress={() => navigation.replace('Register')}>
              <Text style={[styles.footerLink, { color: colors.purple, fontFamily: fonts.bodySemi }]}>
                {' '}Create an account
              </Text>
            </Pressable>
          </View>

          <Pressable style={styles.forgot} onPress={() => navigation.navigate('ForgotPassword')} hitSlop={8}>
            <Text style={[styles.forgotText, { color: colors.muted, fontFamily: fonts.body }]}>
              Forgot your password?
            </Text>
          </Pressable>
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
  forgot: { alignItems: 'center', paddingTop: 18 },
  forgotText: { fontSize: 13 },
  backBtn: { width: 40, height: 40, alignItems: 'center', justifyContent: 'center' },
  topTitle: { fontSize: 15 },
  content: { paddingHorizontal: 24, paddingBottom: 32 },
  brand: { alignItems: 'center', marginTop: 14, marginBottom: 18 },
  logoBox: {
    width: 54,
    height: 54,
    borderRadius: 16,
    alignItems: 'center',
    justifyContent: 'center',
    shadowColor: '#6F4E37',
    shadowOpacity: 0.3,
    shadowRadius: 12,
    shadowOffset: { width: 0, height: 6 },
    elevation: 5,
  },
  logoText: { color: '#FFFFFF', fontSize: 28 },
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
