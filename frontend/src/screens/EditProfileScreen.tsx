import React, { useState } from 'react';
import { ActivityIndicator, Pressable, ScrollView, StyleSheet, Text, TextInput, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import * as ImagePicker from 'expo-image-picker';
import * as ImageManipulator from 'expo-image-manipulator';
import { useTheme } from '../theme/ThemeContext';
import { useToast } from '../toast/ToastContext';
import { useAuth } from '../auth/AuthContext';
import { Avatar } from '../components/Avatar';
import { ChevronLeftIcon } from '../components/Icon';
import { updateProfile, uploadAvatar, type ReaderAccount } from '../services/api';
import type { RootStackParamList } from '../navigation/types';

type Props = NativeStackScreenProps<RootStackParamList, 'EditProfile'>;

export function EditProfileScreen({ navigation }: Props) {
  const { colors, fonts } = useTheme();
  const { showToast } = useToast();
  const { account, refresh } = useAuth();
  const reader = account as ReaderAccount | null;

  const [username, setUsername] = useState(reader?.username ?? '');
  const [bio, setBio] = useState(reader?.bio ?? '');
  const [saving, setSaving] = useState(false);
  const [uploading, setUploading] = useState(false);

  const canSave = username.trim().length >= 3 && !saving;

  const onSave = async () => {
    if (!canSave) {
      showToast('Username must be at least 3 characters', 'error');
      return;
    }
    setSaving(true);
    try {
      await updateProfile({ username: username.trim(), bio: bio.trim() });
      await refresh();
      showToast('Profile updated', 'success');
      navigation.goBack();
    } catch (e) {
      showToast(e instanceof Error ? e.message : 'Could not update profile', 'error');
      setSaving(false);
    }
  };

  /** Pick an image, resize + compress it, then upload as the new avatar. */
  const pickAndUploadPhoto = async () => {
    try {
      const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
      if (!perm.granted) {
        showToast('Photo library permission is required', 'error');
        return;
      }

      const picked = await ImagePicker.launchImageLibraryAsync({
        mediaTypes: ['images'],
        allowsEditing: true,
        aspect: [1, 1],
        quality: 1,
      });
      if (picked.canceled || picked.assets.length === 0) {
        return;
      }

      setUploading(true);
      const uri = picked.assets[0].uri;
      const processed = await ImageManipulator.manipulateAsync(
        uri,
        [{ resize: { width: 512, height: 512 } }],
        { compress: 0.7, format: ImageManipulator.SaveFormat.JPEG, base64: true },
      );

      if (!processed.base64) {
        throw new Error('Could not encode the image');
      }
      const dataUri = `data:image/jpeg;base64,${processed.base64}`;

      await uploadAvatar(dataUri);
      await refresh();
      showToast('Photo updated', 'success');
    } catch (e) {
      showToast(e instanceof Error ? e.message : 'Could not update photo', 'error');
    } finally {
      setUploading(false);
    }
  };

  const field = (label: string) => (
    <Text style={[styles.label, { color: colors.muted, fontFamily: fonts.bodyMedium }]}>{label}</Text>
  );

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.bg }]} edges={['top', 'bottom']}>
      <View style={styles.topBar}>
        <Pressable style={styles.topBtn} onPress={() => navigation.goBack()}>
          <ChevronLeftIcon size={24} color={colors.text} />
        </Pressable>
        <Text style={[styles.topTitle, { color: colors.text, fontFamily: fonts.bodySemi }]}>Edit profile</Text>
        <Pressable style={styles.topBtn} onPress={onSave} disabled={!canSave} hitSlop={6}>
          <Text style={[styles.saveBtn, { color: canSave ? colors.purple : colors.muted, fontFamily: fonts.bodySemi }]}>
            {saving ? 'Saving…' : 'Save'}
          </Text>
        </Pressable>
      </View>

      <ScrollView
        showsVerticalScrollIndicator={false}
        contentContainerStyle={styles.content}
        keyboardShouldPersistTaps="handled"
      >
        {/* Avatar photo upload */}
        <View style={styles.photoWrap}>
          <Avatar name={username.trim() || 'R'} avatar={reader?.avatar} size={104} />
          <Pressable
            style={[styles.photoBtn, { borderColor: colors.border, backgroundColor: colors.card }]}
            onPress={pickAndUploadPhoto}
            disabled={uploading}
          >
            {uploading ? (
              <ActivityIndicator size="small" color={colors.purple} />
            ) : (
              <Text style={[styles.photoBtnText, { color: colors.text, fontFamily: fonts.bodyMedium }]}>
                Change photo
              </Text>
            )}
          </Pressable>
          <Text style={[styles.photoHint, { color: colors.muted, fontFamily: fonts.body }]}>
            JPG · resized to 512px · compressed
          </Text>
        </View>

        {field('Username')}
        <TextInput
          style={[styles.input, { backgroundColor: colors.card, borderColor: colors.border, color: colors.text, fontFamily: fonts.body }]}
          value={username}
          onChangeText={setUsername}
          placeholder="Your username"
          placeholderTextColor={colors.muted}
          autoCapitalize="none"
          autoCorrect={false}
        />

        {field('Bio')}
        <TextInput
          style={[
            styles.input,
            styles.textArea,
            { backgroundColor: colors.card, borderColor: colors.border, color: colors.text, fontFamily: fonts.body },
          ]}
          value={bio}
          onChangeText={setBio}
          placeholder="Tell readers about yourself…"
          placeholderTextColor={colors.muted}
          multiline
          maxLength={300}
          textAlignVertical="top"
        />
        <Text style={[styles.hint, { color: colors.muted, fontFamily: fonts.body }]}>
          {bio.length}/300 characters
        </Text>

        <Pressable
          style={[styles.submit, { backgroundColor: canSave ? colors.purple : colors.muted }]}
          onPress={onSave}
          disabled={!canSave}
        >
          <Text style={[styles.submitText, { color: colors.onPrimary, fontFamily: fonts.bodySemi }]}>Save changes</Text>
        </Pressable>
      </ScrollView>
    </SafeAreaView>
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
  topBtn: { minWidth: 60, alignItems: 'center', justifyContent: 'center', paddingVertical: 8 },
  topTitle: { fontSize: 15 },
  saveBtn: { fontSize: 14 },
  content: { paddingHorizontal: 22, paddingTop: 12, paddingBottom: 40, gap: 8 },
  photoWrap: { alignItems: 'center', gap: 12, paddingVertical: 8 },
  photoBtn: {
    borderRadius: 999,
    borderWidth: 1,
    paddingHorizontal: 24,
    paddingVertical: 9,
    minWidth: 140,
    alignItems: 'center',
  },
  photoBtnText: { fontSize: 13 },
  photoHint: { fontSize: 11 },
  label: { fontSize: 13, marginTop: 10, marginBottom: -2 },
  input: {
    height: 52,
    borderRadius: 13,
    borderWidth: 1,
    paddingHorizontal: 16,
    fontSize: 14,
  },
  textArea: { height: 120, paddingTop: 14, paddingBottom: 14 },
  hint: { fontSize: 11, alignSelf: 'flex-end', marginTop: -4 },
  submit: {
    marginTop: 28,
    height: 52,
    borderRadius: 26,
    alignItems: 'center',
    justifyContent: 'center',
  },
  submitText: { fontSize: 15 },
});

