<?php
// Modèle de configuration d'envoi des emails.
// Copiez ce fichier en config/mail.local.php puis mettez vos propres identifiants.
// config/mail.local.php est ignoré par Git : ne le committez jamais (il contient une clé secrète).

// Resend (https://resend.com/api-keys) : l'identifiant est toujours « resend », le mot de passe est la clé API.
// Sans domaine vérifié chez Resend, l'expéditeur doit rester onboarding@resend.dev
// et les emails ne partent que vers l'adresse du compte Resend.
putenv('PS_MAIL_HOST=smtp.resend.com');
putenv('PS_MAIL_PORT=587');
putenv('PS_MAIL_ENCRYPTION=tls');
putenv('PS_MAIL_USERNAME=resend');
putenv('PS_MAIL_PASSWORD=re_votre_cle_api');
putenv('PS_MAIL_FROM_EMAIL=onboarding@resend.dev');
putenv('PS_MAIL_FROM_NAME=ParkShare');

// Ou Gmail, avec un mot de passe d'application (limite d'envoi quotidienne fixée par Google) :
// putenv('PS_MAIL_HOST=smtp.gmail.com');
// putenv('PS_MAIL_PORT=587');
// putenv('PS_MAIL_ENCRYPTION=tls');
// putenv('PS_MAIL_USERNAME=votre.adresse@gmail.com');
// putenv('PS_MAIL_PASSWORD=mot_de_passe_application');
// putenv('PS_MAIL_FROM_EMAIL=votre.adresse@gmail.com');
