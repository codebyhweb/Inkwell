import React, { createContext, useContext, useMemo, useState } from 'react';
import { darkColors, fonts, lightColors, type AppFonts, type ThemeColors } from './tokens';

interface ThemeValue {
  colors: ThemeColors;
  fonts: AppFonts;
  isDark: boolean;
  toggle: () => void;
  setDark: (value: boolean) => void;
}

const ThemeContext = createContext<ThemeValue | undefined>(undefined);

export function ThemeProvider({ children }: { children: React.ReactNode }) {
  const [isDark, setIsDark] = useState(false);

  const value = useMemo<ThemeValue>(
    () => ({
      colors: isDark ? darkColors : lightColors,
      fonts,
      isDark,
      toggle: () => setIsDark((v) => !v),
      setDark: setIsDark,
    }),
    [isDark],
  );

  return <ThemeContext.Provider value={value}>{children}</ThemeContext.Provider>;
}

export function useTheme(): ThemeValue {
  const ctx = useContext(ThemeContext);
  if (!ctx) {
    throw new Error('useTheme must be used within a ThemeProvider');
  }
  return ctx;
}
