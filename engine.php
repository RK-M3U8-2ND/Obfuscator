<?php
// engine.php – Core obfuscation engine

require_once __DIR__ . '/config.php';

class Obfuscator {
    private $language;
    private $level;
    private $options;
    private $input;
    private $output;

    public function __construct($input, $language, $level, $options = []) {
        $this->input = $input;
        $this->language = strtolower($language);
        $this->level = $level;
        $this->options = $options;
        $this->output = '';
    }

    /**
     * Main obfuscation entry point
     */
    public function obfuscate() {
        // Dispatch to language-specific method
        $method = 'obfuscate' . ucfirst($this->language);
        if (method_exists($this, $method)) {
            $this->$method();
        } else {
            // Fallback: just minify or copy
            $this->output = $this->input;
        }
        return $this->output;
    }

    /**
     * HTML obfuscation
     */
    private function obfuscateHtml() {
        // Minify: remove comments, extra whitespace
        $content = $this->input;
        // Remove HTML comments
        $content = preg_replace('/<!--(?!>|->).*?-->/s', '', $content);
        // Remove whitespace between tags
        $content = preg_replace('/>\s+</', '><', $content);
        // Obfuscate inline JS and CSS (could be extended)
        // For light level: just minify
        if ($this->level === 'medium' || $this->level === 'extreme') {
            // Extract <script> and <style> and obfuscate separately
            $content = $this->obfuscateScriptsAndStyles($content);
        }
        $this->output = $content;
    }

    private function obfuscateScriptsAndStyles($html) {
        // Simple placeholder: obfuscate JS inside <script> tags
        // This is a basic implementation; for production, use a parser
        return preg_replace_callback(
            '/<script[^>]*>(.*?)<\/script>/is',
            function ($matches) {
                $js = $matches[1];
                $obfuscated = $this->obfuscateJsString($js);
                return "<script>{$obfuscated}</script>";
            },
            $html
        );
    }

    /**
     * CSS obfuscation
     */
    private function obfuscateCss() {
        $content = $this->input;
        // Minify: remove comments, whitespace
        $content = preg_replace('!/\*[^*]*\*+([^/][^*]*\*+)*/!', '', $content);
        $content = preg_replace('/\s+/', ' ', $content);
        $content = preg_replace('/\s*([{}:;,])\s*/', '$1', $content);
        // Rename class names? For now, just minify.
        if ($this->level === 'extreme') {
            // Add fake rules (dead code)
            $fake = '.fake-' . bin2hex(random_bytes(4)) . '{display:none;}';
            $content .= $fake;
        }
        $this->output = $content;
    }

    /**
     * JavaScript obfuscation
     */
    private function obfuscateJs() {
        $this->output = $this->obfuscateJsString($this->input);
    }

    private function obfuscateJsString($js) {
        $content = $js;
        // Minify: remove comments and extra whitespace
        $content = preg_replace('!/\*[^*]*\*+([^/][^*]*\*+)*/!', '', $content);
        $content = preg_replace('/\/\/.*/', '', $content);
        $content = preg_replace('/\s+/', ' ', $content);
        $content = preg_replace('/\s*([{};:,])\s*/', '$1', $content);

        if ($this->level === 'medium' || $this->level === 'extreme') {
            // Simple variable renaming (only for var/let/const)
            // This is a naïve approach; real obfuscation would need a parser
            $content = $this->renameVariables($content);

            // String encoding (simple hex)
            $content = $this->encodeStrings($content);

            // Dead code injection
            if ($this->level === 'extreme') {
                $content = $this->injectDeadCode($content);
            }
        }
        return $content;
    }

    /**
     * JSON obfuscation: minify and encode strings
     */
    private function obfuscateJson() {
        $data = json_decode($this->input, true);
        if ($data === null) {
            $this->output = $this->input; // invalid JSON, leave as-is
            return;
        }
        // Minify: remove whitespace
        $minified = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($this->level === 'medium' || $this->level === 'extreme') {
            // Encode string values
            $this->output = $this->encodeJsonStrings($minified);
        } else {
            $this->output = $minified;
        }
    }

    private function encodeJsonStrings($json) {
        // Convert string values to hex or base64
        return preg_replace_callback(
            '/"([^"\\\\]*(?:\\\\.[^"\\\\]*)*)"/',
            function ($matches) {
                $str = $matches[1];
                // Avoid encoding if it's a key (we'll keep keys as-is)
                // Simple heuristic: if it's a key, it's followed by ':'
                // But we can't easily differentiate; we'll just encode all strings.
                $encoded = '\\x' . bin2hex($str);
                return '"' . $encoded . '"';
            },
            $json
        );
    }

    /**
     * PHP obfuscation
     */
    private function obfuscatePhp() {
        // Use token_get_all to rename variables and functions
        $tokens = token_get_all($this->input);
        $output = '';
        $varMap = [];
        $funcMap = [];
        $varCount = 0;
        $funcCount = 0;

        foreach ($tokens as $token) {
            if (is_array($token)) {
                $id = $token[0];
                $text = $token[1];
                if ($id === T_VARIABLE) {
                    // Rename variable
                    $name = substr($text, 1); // remove $
                    if (!isset($varMap[$name])) {
                        $varMap[$name] = '_' . $this->randomIdentifier(++$varCount);
                    }
                    $output .= '$' . $varMap[$name];
                } elseif ($id === T_STRING && $this->isFunctionName($tokens, $token)) {
                    // Rename function (only if it's a user-defined function)
                    // For simplicity, we'll rename all function names that are not built-in
                    // This is risky; we'll skip for now.
                    $output .= $text;
                } else {
                    $output .= $text;
                }
            } else {
                $output .= $token;
            }
        }

        // Additional dead code injection for extreme
        if ($this->level === 'extreme') {
            $output = $this->injectPhpDeadCode($output);
        }

        $this->output = $output;
    }

    private function isFunctionName($tokens, $token) {
        // Simple: check if next token is '('
        // This is a naïve approach
        return false; // disable for now
    }

    private function randomIdentifier($seed) {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $len = 6 + ($seed % 5);
        return substr(str_shuffle($chars), 0, $len);
    }

    /**
     * Node.js JavaScript (same as JS)
     */
    private function obfuscateNodejs() {
        $this->obfuscateJs();
    }

    // ---- Helper methods ----

    private function renameVariables($code) {
        // Simple variable renaming: find var/let/const declarations
        // This is limited; we'll only rename variables declared with var/let/const
        // We'll use a map and replace occurrences.
        $pattern = '/(var|let|const)\s+(\w+)\s*[=;,]/';
        $varMap = [];
        $count = 0;
        $code = preg_replace_callback($pattern, function ($matches) use (&$varMap, &$count) {
            $var = $matches[2];
            if (!isset($varMap[$var])) {
                $varMap[$var] = '_' . $this->randomIdentifier(++$count);
            }
            return $matches[1] . ' ' . $varMap[$var] . ' ';
        }, $code);

        // Now replace all occurrences of these variables in the code
        foreach ($varMap as $original => $new) {
            // Use word boundaries to avoid partial matches
            $code = preg_replace('/\b' . preg_quote($original, '/') . '\b/', $new, $code);
        }
        return $code;
    }

    private function encodeStrings($code) {
        // Encode string literals (double-quoted and single-quoted)
        // For simplicity, we'll only handle double-quoted strings
        return preg_replace_callback(
            '/"([^"\\\\]*(?:\\\\.[^"\\\\]*)*)"/',
            function ($matches) {
                $str = $matches[1];
                $hex = bin2hex($str);
                return '"\x' . $hex . '"';
            },
            $code
        );
    }

    private function injectDeadCode($code) {
        // Insert a random harmless statement like "var _fake = 0;"
        $fakeVar = '_' . $this->randomIdentifier(rand(1, 100));
        $fakeCode = "var {$fakeVar}=0;";
        // Insert after the first semicolon or at the top
        $pos = strpos($code, ';');
        if ($pos !== false) {
            $code = substr($code, 0, $pos + 1) . $fakeCode . substr($code, $pos + 1);
        } else {
            $code = $fakeCode . $code;
        }
        return $code;
    }

    private function injectPhpDeadCode($code) {
        $fakeVar = '_' . $this->randomIdentifier(rand(1, 100));
        $fakeCode = " \${$fakeVar}=0; ";
        $pos = strpos($code, '<?php');
        if ($pos !== false) {
            $pos += 5;
            $code = substr($code, 0, $pos) . $fakeCode . substr($code, $pos);
        }
        return $code;
    }
}
?>