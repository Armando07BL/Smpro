<?php
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = htmlspecialchars($_POST['nombre']);
    $correo = htmlspecialchars($_POST['correo']);
    $numero = htmlspecialchars($_POST['numero']);
    
    $to = "contacto@smpro.mx"; // Cambia esto a tu dirección de correo electrónico
    $subject = "Nuevo mensaje de contacto";
    $message = "
    Nombre: $nombre\n
    Correo: $correo\n
    Número: $numero\n
    ";
    $headers = "From: $correo\r\n";
    $headers .= "Reply-To: $correo\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();
    
    if (mail($to, $subject, $message, $headers)) {
        // Redirigir a la página de inicio después de enviar el correo correctamente
        header("Location: thankyou.html");
        exit();
    } else {
        echo "Error al enviar el correo.";
    }
} else {
    echo "Método de solicitud no válido.";
}
?>

