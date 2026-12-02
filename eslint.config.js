import js from "@eslint/js";
import globals from "globals";

export default [
    {
        ignores: ["vendor/**", "node_modules/**", "html/sign_up_page/face-api.min.js"],
    },
    js.configs.recommended,
    {
        files: ["js/**/*.js"],
        languageOptions: {
            ecmaVersion: 2022,
            sourceType: "script",
            globals: { ...globals.browser },
        },
        rules: {
            "no-unused-vars": ["error", { args: "after-used" }],
            eqeqeq: ["error", "always"],
            "prefer-const": "error",
            "no-var": "error",
        },
    },
    {
        files: ["tests/js/**/*.js", "*.config.js"],
        languageOptions: {
            ecmaVersion: 2022,
            sourceType: "module",
            globals: { ...globals.node, ...globals.browser },
        },
    },
];
