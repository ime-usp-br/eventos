# =============================================================================
# Eventos IME — proxy HTTP (nginx)
# =============================================================================
# Imagem dedicada ao proxy. O runtime Laravel (php-fpm) fica no serviço app.
# Apenas arquivos públicos e a configuração do nginx entram nesta imagem.
# =============================================================================

FROM nginx:1.27-alpine

COPY docker/nginx/default.conf.template /etc/nginx/templates/default.conf.template
COPY public /var/www/public

EXPOSE 80
