import js from '@eslint/js';
import ts from 'typescript-eslint';
import react from 'eslint-plugin-react';
import hooks from 'eslint-plugin-react-hooks';
import globals from 'globals';

export default ts.config(
    { ignores: ['public/build/**', 'node_modules/**'] },
    js.configs.recommended,
    ...ts.configs.recommended,
    {
        files: ['resources/js/**/*.{js,ts,tsx}'],
        languageOptions: { globals: globals.browser },
        plugins: { react, 'react-hooks': hooks },
        settings: { react: { version: 'detect' } },
        rules: {
            ...hooks.configs.recommended.rules,
            'no-console': 'error',
            '@typescript-eslint/no-explicit-any': 'error',
        },
    },
);
