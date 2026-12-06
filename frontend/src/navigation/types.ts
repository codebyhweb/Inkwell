import type { Story } from '../services/api';

export type RootStackParamList = {
  Onboarding: undefined;
  Register: undefined;
  Login: undefined;
  Interests: undefined;
  Main: undefined;
  StoryDetail: { story: Story };
  Reader: { story: Story; initialChapter?: number };
  WriterProfile: { writerUuid: string; penName?: string };
  Settings: undefined;
  Badges: undefined;
  ReadingGoals: undefined;
  Premium: undefined;
  Notifications: undefined;
  EditProfile: undefined;
  History: undefined;
  Challenges: undefined;
  Clubs: undefined;
  ClubDetail: { clubUuid: string; clubName?: string };
  ForgotPassword: undefined;
  AccountSecurity: undefined;
  BlockedUsers: undefined;
};

export type MainTabParamList = {
  Home: undefined;
  Discover: undefined;
  Library: undefined;
  Profile: undefined;
};
