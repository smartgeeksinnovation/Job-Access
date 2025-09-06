<?php
/*
===============================================
JOB-ACCESS - VALIDATION SÉCURISÉE
Smart-Geeks-Innovation 2025
Fonctions de validation et sécurisation des données
===============================================
*/

class SecurityValidator {
    
    /**
     * Valider et nettoyer les données d'entrée
     */
    public static function validateInput($data, $rules = []) {
        $errors = [];
        $cleanData = [];
        
        foreach ($rules as $field => $rule) {
            $value = $data[$field] ?? null;
            
            // Vérifier si le champ est requis
            if (isset($rule['required']) && $rule['required'] && empty($value)) {
                $errors[$field] = "Le champ {$field} est requis";
                continue;
            }
            
            // Si la valeur est vide et non requise, passer au suivant
            if (empty($value) && !isset($rule['required'])) {
                $cleanData[$field] = null;
                continue;
            }
            
            // Appliquer les validations
            $cleanValue = self::applyValidationRules($value, $rule, $field, $errors);
            if (!isset($errors[$field])) {
                $cleanData[$field] = $cleanValue;
            }
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'data' => $cleanData
        ];
    }
    
    private static function applyValidationRules($value, $rule, $field, &$errors) {
        // Nettoyer la valeur de base
        $cleanValue = is_string($value) ? sanitizeInput($value) : $value;
        
        // Type de validation
        if (isset($rule['type'])) {
            switch ($rule['type']) {
                case 'email':
                    if (!filter_var($cleanValue, FILTER_VALIDATE_EMAIL)) {
                        $errors[$field] = "Format email invalide";
                        return null;
                    }
                    $cleanValue = strtolower(trim($cleanValue));
                    break;
                    
                case 'phone':
                    $phone = preg_replace('/\s+/', '', $cleanValue);
                    if (!preg_match('/^[6-9]\d{8}$/', $phone)) {
                        $errors[$field] = "Numéro de téléphone camerounais invalide";
                        return null;
                    }
                    $cleanValue = $phone;
                    break;
                    
                case 'url':
                    if (!filter_var($cleanValue, FILTER_VALIDATE_URL)) {
                        $errors[$field] = "URL invalide";
                        return null;
                    }
                    break;
                    
                case 'date':
                    $date = DateTime::createFromFormat('Y-m-d', $cleanValue);
                    if (!$date || $date->format('Y-m-d') !== $cleanValue) {
                        $errors[$field] = "Date invalide (format: YYYY-MM-DD)";
                        return null;
                    }
                    break;
                    
                case 'integer':
                    if (!filter_var($cleanValue, FILTER_VALIDATE_INT)) {
                        $errors[$field] = "Nombre entier requis";
                        return null;
                    }
                    $cleanValue = intval($cleanValue);
                    break;
                    
                case 'float':
                    if (!filter_var($cleanValue, FILTER_VALIDATE_FLOAT)) {
                        $errors[$field] = "Nombre décimal requis";
                        return null;
                    }
                    $cleanValue = floatval($cleanValue);
                    break;
                    
                case 'boolean':
                    $cleanValue = filter_var($cleanValue, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                    if ($cleanValue === null) {
                        $errors[$field] = "Valeur booléenne requise";
                        return null;
                    }
                    break;
            }
        }
        
        // Longueur minimale
        if (isset($rule['min_length']) && strlen($cleanValue) < $rule['min_length']) {
            $errors[$field] = "Minimum {$rule['min_length']} caractères requis";
            return null;
        }
        
        // Longueur maximale
        if (isset($rule['max_length']) && strlen($cleanValue) > $rule['max_length']) {
            $errors[$field] = "Maximum {$rule['max_length']} caractères autorisés";
            return null;
        }
        
        // Valeurs autorisées
        if (isset($rule['in']) && !in_array($cleanValue, $rule['in'])) {
            $errors[$field] = "Valeur non autorisée";
            return null;
        }
        
        // Expression régulière
        if (isset($rule['pattern']) && !preg_match($rule['pattern'], $cleanValue)) {
            $errors[$field] = $rule['pattern_message'] ?? "Format invalide";
            return null;
        }
        
        // Validation personnalisée
        if (isset($rule['custom']) && is_callable($rule['custom'])) {
            $result = $rule['custom']($cleanValue);
            if ($result !== true) {
                $errors[$field] = is_string($result) ? $result : "Validation personnalisée échouée";
                return null;
            }
        }
        
        return $cleanValue;
    }
    
    /**
     * Valider un mot de passe
     */
    public static function validatePassword($password) {
        $errors = [];
        
        if (strlen($password) < 8) {
            $errors[] = "Au moins 8 caractères requis";
        }
        
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = "Au moins une minuscule requise";
        }
        
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = "Au moins une majuscule requise";
        }
        
        if (!preg_match('/\d/', $password)) {
            $errors[] = "Au moins un chiffre requis";
        }
        
        if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
            $errors[] = "Au moins un caractère spécial recommandé";
        }
        
        // Vérifier contre les mots de passe communs
        $commonPasswords = [
            'password', '123456', '123456789', 'qwerty', 'abc123',
            'password123', 'admin', 'letmein', 'welcome', 'monkey'
        ];
        
        if (in_array(strtolower($password), $commonPasswords)) {
            $errors[] = "Mot de passe trop commun";
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'strength' => self::calculatePasswordStrength($password)
        ];
    }
    
    private static function calculatePasswordStrength($password) {
        $score = 0;
        
        if (strlen($password) >= 8) $score++;
        if (strlen($password) >= 12) $score++;
        if (preg_match('/[a-z]/', $password)) $score++;
        if (preg_match('/[A-Z]/', $password)) $score++;
        if (preg_match('/\d/', $password)) $score++;
        if (preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) $score++;
        
        $levels = ['Très faible', 'Faible', 'Moyen', 'Fort', 'Très fort'];
        return [
            'score' => $score,
            'level' => $levels[min($score, 4)]
        ];
    }
    
    /**
     * Valider un fichier uploadé
     */
    public static function validateFile($file, $options = []) {
        $errors = [];
        
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            $errors[] = "Fichier non valide";
            return ['valid' => false, 'errors' => $errors];
        }
        
        // Taille maximale
        $maxSize = $options['max_size'] ?? MAX_FILE_SIZE;
        if ($file['size'] > $maxSize) {
            $errors[] = "Fichier trop volumineux (max " . formatBytes($maxSize) . ")";
        }
        
        // Types autorisés
        if (isset($options['allowed_types'])) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            
            if (!in_array($mimeType, $options['allowed_types'])) {
                $errors[] = "Type de fichier non autorisé";
            }
        }
        
        // Vérification d'image si nécessaire
        if (isset($options['is_image']) && $options['is_image']) {
            $imageInfo = getimagesize($file['tmp_name']);
            if (!$imageInfo) {
                $errors[] = "Le fichier n'est pas une image valide";
            } else {
                // Dimensions minimales/maximales
                if (isset($options['min_width']) && $imageInfo[0] < $options['min_width']) {
                    $errors[] = "Largeur minimale: {$options['min_width']}px";
                }
                if (isset($options['max_width']) && $imageInfo[0] > $options['max_width']) {
                    $errors[] = "Largeur maximale: {$options['max_width']}px";
                }
                if (isset($options['min_height']) && $imageInfo[1] < $options['min_height']) {
                    $errors[] = "Hauteur minimale: {$options['min_height']}px";
                }
                if (isset($options['max_height']) && $imageInfo[1] > $options['max_height']) {
                    $errors[] = "Hauteur maximale: {$options['max_height']}px";
                }
            }
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'info' => [
                'size' => $file['size'],
                'type' => $file['type'],
                'name' => $file['name']
            ]
        ];
    }
    
    /**
     * Détecter et prévenir les attaques XSS
     */
    public static function preventXSS($input) {
        if (is_array($input)) {
            return array_map([self::class, 'preventXSS'], $input);
        }
        
        if (!is_string($input)) {
            return $input;
        }
        
        // Supprimer les balises dangereuses
        $input = strip_tags($input, '<p><br><strong><em><u><a><ul><ol><li>');
        
        // Échapper les caractères HTML
        $input = htmlspecialchars($input, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        
        // Supprimer les attributs JavaScript
        $input = preg_replace('/on\w+\s*=\s*["\'][^"\']*["\']/i', '', $input);
        
        return $input;
    }
    
    /**
     * Valider et nettoyer une requête SQL
     */
    public static function validateSQLInput($input) {
        // Mots-clés SQL dangereux
        $dangerousKeywords = [
            'DROP', 'DELETE', 'TRUNCATE', 'ALTER', 'CREATE', 'INSERT',
            'UPDATE', 'EXEC', 'EXECUTE', 'UNION', 'SCRIPT', 'JAVASCRIPT'
        ];
        
        $upperInput = strtoupper($input);
        foreach ($dangerousKeywords as $keyword) {
            if (strpos($upperInput, $keyword) !== false) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Limiter le taux de requêtes (rate limiting)
     */
    public static function checkRateLimit($identifier, $maxRequests = 60, $timeWindow = 3600) {
        $cacheKey = "rate_limit_" . md5($identifier);
        $cacheFile = sys_get_temp_dir() . "/" . $cacheKey;
        
        $now = time();
        $requests = [];
        
        // Charger les requêtes existantes
        if (file_exists($cacheFile)) {
            $data = file_get_contents($cacheFile);
            $requests = json_decode($data, true) ?: [];
        }
        
        // Supprimer les requêtes anciennes
        $requests = array_filter($requests, function($timestamp) use ($now, $timeWindow) {
            return ($now - $timestamp) < $timeWindow;
        });
        
        // Vérifier la limite
        if (count($requests) >= $maxRequests) {
            return false;
        }
        
        // Ajouter la requête actuelle
        $requests[] = $now;
        
        // Sauvegarder
        file_put_contents($cacheFile, json_encode($requests), LOCK_EX);
        
        return true;
    }
}

/**
 * Formater la taille en octets
 */
function formatBytes($size, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    
    for ($i = 0; $size > 1024 && $i < count($units) - 1; $i++) {
        $size /= 1024;
    }
    
    return round($size, $precision) . ' ' . $units[$i];
}

?>
