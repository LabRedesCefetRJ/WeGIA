#!/bin/bash
LOCALIP=`hostname -I | xargs`
ADDRESS="http://$LOCALIP/WeGIA/instalador/"

check_debian_13() {
    # Obtém a versão do Debian do arquivo /etc/os-release
    local VERSION_CODENAME=$(cat /etc/os-release | grep VERSION_CODENAME | cut -d'=' -f2)

    # Verifica se a versão é "trixie"
    if [[ "$VERSION_CODENAME" != "trixie" ]]; then
        echo "Este script só pode ser executado no Debian 13 (Trixie)."
        exit 1
    else
        echo "Debian 13 [ok]"
    fi
}

add_backports_repo() {
    local BACKPORTS="deb http://deb.debian.org/debian trixie-backports main contrib non-free non-free-firmware"

    if ! grep -q "trixie-backports" /etc/apt/sources.list; then
        echo "$BACKPORTS" | tee -a /etc/apt/sources.list
        echo "Adding Backport Repository [ok]"
    else
        echo "Debian 13 Backports Repository [ok]"
    fi
}

install_localdeps(){
    apt update
    apt install sudo git curl -y
    apt install openssl -y
    apt install mariadb-server -y
    apt install apache2 composer npm php8.4 php8.4-cli php8.4-common php8.4-curl php8.4-gd php8.4-intl php8.4-mbstring php8.4-mysql php8.4-opcache php8.4-readline php8.4-soap php8.4-xml php8.4-zip libapache2-mod-php8.4 -y
}

install_internetdeps(){
    install_localdeps
    apt install python3-certbot-apache -y
    #libpcre3 libpcre3-dev - removido
    apt install -t trixie-backports libapache2-mod-qos libapache2-mod-evasive -y
    
    mkdir /var/log/apache2/evasive
    chown www-data:www-data /var/log/apache2/evasive
    chmod 750 /var/log/apache2/evasive
}

download_wegia(){
    sudo -u www-data git -C /tmp clone -b master --single-branch https://github.com/LabRedesCefetRJ/WeGIA.git
    mv /tmp/WeGIA /var/www/
    cd /var/www/WeGIA/api
    sudo -u www-data composer install

    #preparando NPM
    mkdir -p /var/www/.npm
    chown www-data:www-data /var/www/.npm -R
    cd /var/www/WeGIA/web/
    sudo -u www-data npm ci

    mkdir -p /var/www/bkpWeGIA
    chown www-data:www-data /var/www/bkpWeGIA -R
    openssl genpkey -algorithm RSA -out /var/www/bkpWeGIA/.backup_signing_private.pem -pkeyopt rsa_keygen_bits:2048
    chown root:www-data /var/www/bkpWeGIA/.backup_signing_private.pem
    chmod 750 /var/www/bkpWeGIA/.backup_signing_private.pem
}

conf_wegia_internet(){
    echo "Configurando"
cat <<EOF > /etc/apache2/sites-available/wegia.conf
<VirtualHost *:80>
    ServerName              wegia.instituicao.org 
    DocumentRoot            /var/www/WeGIA/web/
    #ErrorDocument 404       http://wegia.instituicao.org/
    #ErrorDocument 403       http://wegia.instituicao.org/

    <Directory /var/www/WeGIA/web>
        Options -Indexes
        AllowOverride All
        Require all granted
    </Directory>

    <IfModule mod_ratelimit.c>
    <Location />
        SetOutputFilter RATE_LIMIT
        SetEnv rate-limit 500
    </Location>
    </IfModule>

    <IfModule mod_evasive20.c>
        DOSHashTableSize    2048
        DOSPageCount        5
        DOSSiteCount        10
        DOSPageInterval     3
        DOSSiteInterval     3
        DOSBlockingPeriod   10
        DOSLogDir           "/var/log/apache2/evasive"
    </IfModule>

    <IfModule mod_qos.c>
        QS_SrvMaxConn 100
        QS_SrvMaxConnClose 120
        QS_SrvMaxConnPerIP 10
    </IfModule>
</VirtualHost>
EOF

    echo "Apache VirtualHost configurado"

    NEW_SERVER_NAME=$(dialog  --title "Configuração do Virtual Host" --inputbox "Informe o endereço na internet do servidor (ex: wegia.minhainstituicao.org.br)" 10 60  3>&1 1>&2 2>&3)
    if [[ -z "$NEW_SERVER_NAME" ]]; then
        dialog --msgbox "Nenhum endereço informado. A instalação será abortada." 6 60
        exit 1
    fi

    sed -i "s/wegia.instituicao.org/$NEW_SERVER_NAME/" /etc/apache2/sites-available/wegia.conf

    a2enmod evasive
    a2enmod ratelimit
    a2enmod qos
    a2ensite wegia.conf
        
    ADDRESS="http://$NEW_SERVER_NAME/instalador/"
    systemctl reload apache2


    dialog --title "Certificados HTTPS" --yesno "Instalar certificado HTTPS (altamente recomendado)" 6 60

    # Verifica se o usuário aceitou os termos
    if [ $? -eq 0 ]; then
        certbot --apache -d $NEW_SERVER_NAME
        ADDRESS="https://$NEW_SERVER_NAME/instalador/"
        systemctl reload apache2
    else
        clear
    fi
}

conf_wegia_local(){
    ln -s /var/www/WeGIA/web /var/www/html/WeGIA
    a2enmod ssl
    a2ensite default-ssl.conf 
    systemctl restart apache2
}

create_database(){
    DB_USER=$(dialog --title "Configuração do Banco de Dados" --inputbox "Digite um nome de usuário:" 8 40 3>&1 1>&2 2>&3)
    DB_PASSWORD=$(dialog --title "Configuração do Banco de Dados" --insecure --passwordbox "Digite uma senha de usuário:" 8 40 3>&1 1>&2 2>&3)
    clear

    mysql -u root -e "CREATE USER IF NOT EXISTS '$DB_USER'@'localhost'; ALTER USER '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASSWORD';"
    mysql -u root -e "CREATE DATABASE IF NOT EXISTS wegia;"
    mysql -u root -e "GRANT ALL PRIVILEGES ON wegia.* TO '$DB_USER'@'localhost' WITH GRANT OPTION;"
    mysql -u root -e "FLUSH PRIVILEGES;"

    sed -i '/^\[mariadbd\]$/a event_scheduler=ON' /etc/mysql/mariadb.conf.d/50-server.cnf
    systemctl restart mariadb
}

conf_api_web(){

SERVER_NAME_API=$(dialog --title "Configuração da API do sistema" --inputbox "Digite o FQDN da API (api.instituicao.org):" 8 40 3>&1 1>&2 2>&3)

cat > /etc/apache2/sites-available/api.conf <<EOF
<VirtualHost *:80>
ServerName $SERVER_NAME_API
DocumentRoot /var/www/WeGIA/api/public
</VirtualHost>
EOF


a2ensite api.conf
a2enmod rewrite
systemctl reload apache2
certbot --apache -d "$SERVER_NAME_API"

a2dissite api-le-ssl.conf
sed -i '\|^Include /etc/letsencrypt/options-ssl-apache.conf$|a\ RewriteEngine On\n RewriteCond %{REQUEST_FILENAME} !-f\n RewriteCond %{REQUEST_FILENAME} !-d\n RewriteRule ^ index.php [QSA,L]' /etc/apache2/sites-available/api-le-ssl.conf
a2ensite api-le-ssl.conf
systemctl restart apache2

#atualizando as configurações
sed -i "s|^define('API_BASE_URL'.*|define('API_BASE_URL', 'https://${SERVER_NAME_API}/');|" /var/www/WeGIA/web/config.php

}

############################################
# Pré dependencias...
apt install dialog locales -y
if ! locale -a | grep -q "pt_BR.utf8"; then
    echo "Configurando locale pt_BR.UTF-8..."
    sed -i '/pt_BR.UTF-8 UTF-8/s/^# //' /etc/locale.gen
    locale-gen
    update-locale LANG=pt_BR.UTF-8
else
    echo "Locale pt_BR.UTF-8 já está configurado."
fi
export LANG=pt_BR.UTF-8



dialog --title "Aceitação de Licença" --yesno "\
Bem-vindo ao instalador do WeGIA! Este software é distribuído sob a Licença Pública Geral GNU (GPL).
Você está prestes a instalar o WeGIA. Ao continuar, você concorda com os termos de licenciamento e aceita as responsabilidades pelo uso do software.\n
O WeGIA é fornecido no estado em que se encontra, sem garantias de qualquer tipo.\n
Você aceita os termos de licenciamento do WeGIA?" 15 60

# Verifica se o usuário aceitou os termos
if [ $? -eq 0 ]; then
    clear
else
    dialog --msgbox "Você não aceitou os termos. A instalação será abortada." 6 60
    clear
    exit 1
fi

dialog --title "Escolha o Tipo de Instalação" --menu "Escolha a opção desejada:" 15 60 2 \
    1 "Instalação Local" \
    2 "Instalação em Servidor de Internet" 2>/tmp/menu_choice

CHOICE=$(< /tmp/menu_choice)

# Verifica a escolha do usuário
case $CHOICE in
    1)
        dialog --msgbox "Você escolheu Instalação Local. Continuando..." 6 60
        clear
        check_debian_13
        add_backports_repo
        install_localdeps
        download_wegia
        conf_wegia_local
        create_database
        echo "Acesse: $ADDRESS e termine a instalação!"

        ;;
    2)
        dialog --msgbox "Você escolheu Instalação em Servidor de Internet. Continuando..." 6 60
        clear
        check_debian_13
        add_backports_repo
        install_internetdeps
        download_wegia
        conf_wegia_internet
        create_database
        echo "Acesse: $ADDRESS e termine a instalação!"
        echo "Depois de instalada a parte WEB, pressione ENTER para fazer a instalação da API!"
        read
        conf_api_web
        ;;
    *)
        dialog --msgbox "Opção inválida. A instalação será abortada." 6 60
        exit 1
        ;;
esac

echo "FIM!"


#atualização automática dos pagamentos... para quem usa aplicativo
# Colocar no CRONTAB
#/var/www/WeGIA/scripts/sincronizacao_contribuicoes.php >> /var/log/wegia/contribuicoes-cron.log 2>&1
