# Étape 6 : Sécurisation des données - Rapport d'analyse

## 📋 Objectif
Identifier les vulnérabilités de sécurité actuelles dans l'application et proposer des solutions techniques.

---

## 🚨 Problèmes de sécurité identifiés

### 1. **Injection XSS (Cross-Site Scripting)**
**Problème :** Les données JSON sont affichées directement dans le HTML sans échappement.
```javascript
// Code actuel vulnérable
$("#data-containerA").append("<li>" + car.modelName + " " + car.brand + "</li>");
```
**Risque :** Un attaquant pourrait injecter du code JavaScript malveillant dans les données.

### 2. **Manipulation des cookies côté client**
**Problème :** Le cookie `client_id` peut être modifié par l'utilisateur.
```php
// Code actuel
$clientCookie = $_COOKIE['client_id'] ?? '';
```
**Risque :** Un utilisateur peut changer son cookie pour accéder aux données d'autres clients.

### 3. **Accès direct aux fichiers**
**Problème :** Les fichiers JSON et PHP sont accessibles directement via URL.
```
http://localhost:8000/data/cars.json
http://localhost:8000/customs/clienta/modules/cars/ajax.php
```
**Risque :** Accès non autorisé aux données sensibles.

### 4. **Absence de validation des données**
**Problème :** Aucune vérification de la validité des données reçues.

---

## 🛡️ Solutions techniques proposées

### Solution 1 : Échappement des données (XSS)
**Implémentation :**
```php
// Dans edit.php - Sécuriser les données PHP
$carId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$carId) {
    echo "<p>ID invalide</p>";
    exit;
}
```

```javascript
// Dans les fichiers AJAX - Échapper les données JavaScript
$("#data-containerA").append(
    "<li>" + 
    $('<div>').text(car.modelName).html() + " " + 
    $('<div>').text(car.brand).html() + 
    "</li>"
);
```

### Solution 2 : Sécurisation des cookies
**Implémentation :**
```php
// Créer un token sécurisé au lieu d'utiliser directement l'ID client
function generateSecureToken($clientId) {
    $secret = 'your-secret-key-here'; // À stocker dans un fichier de config
    return hash_hmac('sha256', $clientId, $secret);
}

function validateToken($token, $clientId) {
    $expectedToken = generateSecureToken($clientId);
    return hash_equals($expectedToken, $token);
}

// Lors de la connexion
$token = generateSecureToken($client);
setcookie('client_token', $token, time() + 3600, '/', '', true, true);
setcookie('client_id', $client, time() + 3600, '/', '', true, true);
```

### Solution 3 : Contrôle d'accès aux fichiers
**Implémentation :**

Créer un fichier `.htaccess` dans le dossier `data/` :
```apache
# Interdire l'accès direct aux fichiers JSON
<Files "*.json">
    Order Deny,Allow
    Deny from all
</Files>
```

Créer un contrôleur pour les données :
```php
// api.php - Contrôleur sécurisé pour les données
<?php
session_start();

function isValidClient($client) {
    return in_array($client, ['clienta', 'clientb', 'clientc']);
}

function getClientData($client, $dataType) {
    if (!isValidClient($client)) {
        http_response_code(403);
        return json_encode(['error' => 'Accès refusé']);
    }
    
    if ($dataType === 'cars') {
        $data = json_decode(file_get_contents('data/cars.json'), true);
        // Filtrer les données selon le client
        $filteredData = array_filter($data, function($car) use ($client) {
            return $car['customer'] === $client;
        });
        return json_encode(array_values($filteredData));
    }
    
    http_response_code(404);
    return json_encode(['error' => 'Données non trouvées']);
}

// Utilisation
$client = $_GET['client'] ?? '';
$dataType = $_GET['type'] ?? '';
header('Content-Type: application/json');
echo getClientData($client, $dataType);
?>
```


### Solution 4 : Implémentation de sessions sécurisées
**Implémentation :**
```php
// config/session.php - Configuration sécurisée des sessions
<?php
// Configuration sécurisée des sessions
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1); // En HTTPS uniquement
ini_set('session.use_strict_mode', 1);

session_start();

// Régénérer l'ID de session pour éviter la fixation
if (!isset($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = true;
}

function setSecureClientSession($clientId) {
    if (validateClientAccess($clientId)) {
        $_SESSION['client_id'] = $clientId;
        $_SESSION['login_time'] = time();
        return true;
    }
    return false;
}

function getClientFromSession() {
    if (isset($_SESSION['client_id']) && 
        isset($_SESSION['login_time']) && 
        (time() - $_SESSION['login_time']) < 3600) { // Expiration 1h
        return $_SESSION['client_id'];
    }
    return null;
}
?>
```

---
