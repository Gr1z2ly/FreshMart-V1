<?php
declare(strict_types=1);
/**
 * Shared <head> fragment with FreshMart Tailwind design tokens and fonts.
 * Expects $pageTitle (string) to be defined before inclusion.
 */
require_once __DIR__ . '/auth.php';
$title = isset($pageTitle) ? $pageTitle : 'FreshMart';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= h(csrf_token()) ?>">
  <title><?= h($title) ?></title>
  <style>
    /* Viền ô nhập đậm hơn để thấy rõ trên nền trắng (WCAG 1.4.11 >= 3:1) */
    input.border-outline-variant,
    select.border-outline-variant,
    textarea.border-outline-variant {
      border-color: #6F7A6D;
    }

    /* Vùng chạm tối thiểu 44px cho ô nhập, để bấm dễ trên điện thoại.
       Ô tìm kiếm trong header (#global-search-input) nằm trong viên thuốc,
       không cần chiều cao 44px. */
    input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):not(#global-search-input),
    select,
    textarea {
      min-height: 44px;
    }
  </style>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script id="tailwind-config">/** @type {import('tailwindcss').Config} */
globalThis.tailwind = globalThis.tailwind || {};
globalThis.tailwind.config = {
  darkMode: 'class',
  theme: {
    extend: {
      colors: {
        'primary': '#005F22',
        'on-primary': '#FFFFFF',
        'primary-container': '#147A32',
        'on-primary-container': '#A7FFAC',
        'secondary': '#9F4200',
        'on-secondary': '#FFFFFF',
        'secondary-container': '#FD7724',
        'on-secondary-container': '#5D2400',
        'tertiary': '#005B5B',
        'on-tertiary': '#FFFFFF',
        'tertiary-container': '#1B7575',
        'on-tertiary-container': '#A8F8F8',
        'error': '#BA1A1A',
        'on-error': '#FFFFFF',
        'error-container': '#FFDAD6',
        'on-error-container': '#93000A',
        'background': '#F8F9FF',
        'on-background': '#0B1C30',
        'surface': '#F8F9FF',
        'surface-dim': '#CBDBF5',
        'surface-bright': '#F8F9FF',
        'surface-container-lowest': '#FFFFFF',
        'surface-container-low': '#EFF4FF',
        'surface-container': '#E5EEFF',
        'surface-container-high': '#DCE9FF',
        'surface-container-highest': '#D3E4FE',
        'on-surface': '#0B1C30',
        'surface-variant': '#DAE6D6',
        'on-surface-variant': '#3F493E',
        'outline': '#6F7A6D',
        'outline-variant': '#BECABB',
        'inverse-surface': '#213145',
        'inverse-on-surface': '#EAF1FF',
        'inverse-primary': '#7CDB86',
        'shadow': '#000000',
        'scrim': '#000000',
      },
      borderRadius: {
        'sm': '4px',
        'DEFAULT': '8px',
        'md': '12px',
        'lg': '16px',
        'xl': '24px',
        'full': '9999px',
      },
      spacing: {
        'gutter-xs': '4px',
        'gutter-sm': '8px',
        'gutter-md': '16px',
        'gutter-lg': '24px',
        'gutter-xl': '32px',
        'section': '40px',
        'page-margin': '24px',
      },
      fontFamily: {
        'display': ['"Alata"', 'sans-serif'],
        'headline': ['"Alata"', 'sans-serif'],
        'title': ['"Instrument Sans"', 'sans-serif'],
        'body': ['"Instrument Sans"', 'sans-serif'],
        'label': ['"Instrument Sans"', 'sans-serif'],
        'mono': ['"Spline Sans Mono"', 'monospace'],
      },
      fontSize: {
        'display-lg': ['40px', { lineHeight: '48px', letterSpacing: '-0.5px', fontWeight: '400' }],
        'display-lg-mobile': ['28px', { lineHeight: '34px', letterSpacing: '-0.25px', fontWeight: '400' }],
        'headline-lg': ['32px', { lineHeight: '38px', letterSpacing: '-0.25px', fontWeight: '400' }],
        'headline-md': ['24px', { lineHeight: '30px', letterSpacing: '0px', fontWeight: '400' }],
        'headline-sm': ['20px', { lineHeight: '26px', letterSpacing: '0px', fontWeight: '400' }],
        'title-lg': ['18px', { lineHeight: '24px', letterSpacing: '0px', fontWeight: '600' }],
        'title-md': ['16px', { lineHeight: '22px', letterSpacing: '0px', fontWeight: '600' }],
        'body-lg': ['16px', { lineHeight: '24px', letterSpacing: '0px', fontWeight: '400' }],
        'body-md': ['14px', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '400' }],
        'label-lg': ['14px', { lineHeight: '20px', letterSpacing: '0.1px', fontWeight: '600' }],
        'label-md': ['12px', { lineHeight: '16px', letterSpacing: '0.2px', fontWeight: '600' }],
        'label-sm': ['11px', { lineHeight: '14px', letterSpacing: '0.3px', fontWeight: '600' }],
        'mono-sm': ['12px', { lineHeight: '16px', letterSpacing: '0.2px', fontWeight: '500' }],
      },
      transitionDuration: {
        'state-change': '100ms',
        'surface-enter': '240ms',
        'surface-exit': '160ms',
      },
      transitionDelay: {
        'state-change': '0ms',
        'surface-enter': '0ms',
        'surface-exit': '0ms',
      },
      transitionTimingFunction: {
        'state-change': 'ease-out',
        'surface-enter': 'cubic-bezier(0.2, 0, 0, 1)',
        'surface-exit': 'cubic-bezier(0.3, 0, 1, 1)',
      },
    },
  },
};
</script>
  <link href="https://fonts.googleapis.com/css2?family=Alata&amp;family=Instrument+Sans:wght@400;500;600;700&amp;family=Spline+Sans+Mono:wght@500&amp;display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
  <style>.material-symbols-outlined { display: inline-block; width: 1em; height: 1em; line-height: 1 !important; box-sizing: content-box; overflow: hidden; white-space: nowrap; direction: ltr; vertical-align: middle; }</style>
</head>
