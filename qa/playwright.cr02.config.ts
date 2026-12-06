import base from './playwright.chrome.config';
import { defineConfig } from '@playwright/test';

// CR-02 (xe-dich-journal) – spec riêng của Builder, không thay test của QA. Dùng Chrome cài sẵn (channel: 'chrome').
// Chạy: cd qa && SITE=xe-dich-journal npx playwright test -c playwright.cr02.config.ts
// Mỗi lượt gửi 3 form (1 lần mỗi form) → 3 bản ghi xdj_inquiry (private) + 3 email trong runtime/mail/ (giới hạn 5 lần / 10 phút / IP).
export default defineConfig({
  ...base,
  testMatch: [/xe-dich-journal-cr02\.spec\.ts$/],
  outputDir: './artifacts/xe-dich-journal/cr02-results',
  reporter: [['list']],
  workers: 1,
  fullyParallel: false,
  projects: (base.projects ?? []).filter((p) => p.name === 'desktop-1280'),
});
