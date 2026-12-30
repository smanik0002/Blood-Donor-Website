BLOOD DONOR WEBSITE

PUT IT ONLINE
1. Get web hosting that supports PHP 8 (most shared hosting does).
2. The admin password is set in config.php. You can change it on the Admin page after logging in.
   Forgot the new one? Delete data/password.php to use the config.php password again.
3. Upload the zip to the public_html folder and extract it there.
   Upload hidden files too (.htaccess).
4. Make sure the "data" and "uploads" folders are writable.
5. Open your website, click Admin, log in and add donors.
Turn on HTTPS (SSL) in your hosting panel so the password is protected.

TRY IT ON YOUR COMPUTER
Install PHP, open a terminal in this folder and run:
    php -S localhost:8000
Then open http://localhost:8000
(Double-clicking the files will not work, because PHP needs a server.)

UPDATING FROM THE EARLIER VERSION
Keep your own config.php, "data" and "uploads".
Replace the other files. Then edit each old donor to add a location.

BACKUP
Regularly download data/donors.php and the uploads folder.

PRIVACY
Names, addresses and mobile numbers are visible to everyone.
Add a donor only with their permission, and delete them if they ask.
An area or village name is enough as the address.
