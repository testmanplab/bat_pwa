<?php
// Include Azure AD configuration
$clientId = '1b514afc-c1ab-4809-a714-2bdbaf8188c1';
$clientSecret = 'o5m8Q~pDMWNZU5FmROsEsN3V.z1Tw9yMuL-SXawd';
$tenantId = 'aa3f5f63-9b2d-4f28-a97f-4933f8a0cace';
$redirectUri = 'https://localhost/bat_pwa/auth/redirect_uri_temp.php';

// Handle callback from Azure AD
if (isset($_GET['code'])) {
    // Authorization code received from Azure AD
    $code = $_GET['code'];
    // Exchange authorization code for access token
    $tokenUrl = 'https://login.microsoftonline.com/' . $tenantId . '/oauth2/v2.0/token';
    $tokenParams = [
        'client_id' => $clientId,
        'client_secret' => $clientSecret,
        'grant_type' => 'authorization_code',
        'code' => $code,
        'redirect_uri' => $redirectUri,
        'scope' => 'openid email offline_access'
    ];

    $ch = curl_init($tokenUrl);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($tokenParams));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);

    // Decode JSON response
    $tokenData = json_decode($response, true);

    $accessToken = $tokenData['access_token'];
    $refreshToken = $tokenData['refresh_token'];
    // Extract user information from the access token as before
    
    $jwtParts = explode('.', $accessToken);
    $jwtPayload = base64_decode($jwtParts[1]);
    // print_r($jwtPayload);
    $jwtPayloadData = json_decode($jwtPayload, true);
    // print_r($jwtPayloadData['email']);
    // var_dump($jwtPayloadData);
    // exit;
    $userEmail = $jwtPayloadData['email'];       
    $encodedEmail = base64_encode($userEmail);
    $name = (string)$jwtPayloadData['name'];
    $state = (string)$_GET['state'];
} else {
    $authorizationUrl = 'https://login.microsoftonline.com/' . $tenantId . '/oauth2/v2.0/authorize';
    $authorizationParams = array(
        'client_id' => $clientId,
        'response_type' => 'code',
        'redirect_uri' => $redirectUri,
        'scope' => 'openid email'
    );
    $authorizationUrl .= '?' . http_build_query($authorizationParams);
    header('Location: ' . $authorizationUrl);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Redirecting</title>
</head>
<body>
<script type="text/javascript">
    var encodedEmail = "<?php echo $encodedEmail; ?>";
    var name = "<?php echo $name; ?>";
    var state = "<?php echo $state ?>";
    var refresh_token = "<?php echo $refreshToken; ?>";
    
    if(state == 'uat_dashboard') {
        var dashboardUrl = "https://batcanteen.com/uat_dashboard/dashboard.php?email=" + encodeURIComponent(encodedEmail) + "&name=" + name;
    }
    else if(state == 'new'){
        var dashboardUrl = "https://batcanteen.com/new/dashboard.php?email=" + encodeURIComponent(encodedEmail) + "&name=" + name;
    } 
    else if(state == 'pwa'){
         var dashboardUrl = "https://localhost/bat_pwa/auth/session_set.php?email=" + encodeURIComponent(encodedEmail) + "&name=" + name + "&refresh_token=" + refresh_token;
    }
    else {
         var dashboardUrl = "https://batcanteen.com/dashboard/dashboard.php?email=" + encodeURIComponent(encodedEmail) + "&name=" + name;
    }
    // var dashboardUrl = "https://batcanteen.com/canteen_uat/dashboard.php?email=" + encodeURIComponent(encodedEmail) + "&name=" + name;
    window.location.href = dashboardUrl;
</script>
</body>
</html>
