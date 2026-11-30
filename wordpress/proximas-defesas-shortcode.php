<?php

if (!class_exists('Eventos_IME_Proximas_Defesas')) {
    final class Eventos_IME_Proximas_Defesas
    {
        private static $instance = 0;
        private static $styles_printed = false;
        private static $script_printed = false;

        public static function init()
        {
            add_shortcode('proximas_defesas', array(__CLASS__, 'render'));
        }

        public static function render($atts)
        {
            $atts = shortcode_atts(
                array(
                    'titulo' => 'Próximas defesas',
                    'limite' => '0',
                    'nivel' => '',
                    'programa' => '',
                    'detalhes' => 'sim',
                    'cache' => '600',
                    'vazio' => 'Nenhuma defesa agendada no momento.',
                ),
                $atts,
                'proximas_defesas'
            );

            $endpoint = esc_url_raw((string) apply_filters(
                'eventos_ime_defesas_endpoint',
                'https://eventos.ime.usp.br/api/defesas'
            ));

            $html = self::styles();
            $html .= '<div class="defesas-ime">';

            if ($endpoint === '') {
                $html .= self::notice('Não foi possível carregar as próximas defesas no momento.');
                $html .= '</div>';
                return $html;
            }

            $cache_ttl = min(DAY_IN_SECONDS, max(0, (int) $atts['cache']));
            $data = self::fetch_defenses($endpoint, $cache_ttl);

            if (is_wp_error($data)) {
                $html .= self::notice(
                    'Não foi possível carregar as próximas defesas no momento.',
                    $data->get_error_message()
                );
                $html .= '</div>';
                return $html;
            }

            $levels = self::split_filter($atts['nivel']);
            $programs = self::split_filter($atts['programa']);
            $show_details = self::to_bool($atts['detalhes'], true);
            $limit = max(0, (int) $atts['limite']);
            $today = new DateTimeImmutable('today', self::timezone());
            $today_ts = $today->getTimestamp();
            $items = array();

            foreach ($data as $defense) {
                if (!is_array($defense)) {
                    continue;
                }

                if ($levels && !self::contains_any($defense['nivel'] ?? '', $levels)) {
                    continue;
                }

                if ($programs && !self::equals_any($defense['programa'] ?? '', $programs)) {
                    continue;
                }

                $timestamp = self::to_timestamp($defense);

                if ($timestamp !== null && $timestamp < $today_ts) {
                    continue;
                }

                $defense['_eventos_ime_ts'] = $timestamp === null ? PHP_INT_MAX : $timestamp;
                $items[] = $defense;
            }

            usort($items, function ($a, $b) {
                if ($a['_eventos_ime_ts'] === $b['_eventos_ime_ts']) {
                    $title_a = self::normalize($a['trabalho']['titulo'] ?? '');
                    $title_b = self::normalize($b['trabalho']['titulo'] ?? '');
                    return strcmp($title_a, $title_b);
                }

                return $a['_eventos_ime_ts'] < $b['_eventos_ime_ts'] ? -1 : 1;
            });

            if ($limit > 0) {
                $items = array_slice($items, 0, $limit);
            }

            $title = trim((string) $atts['titulo']);

            if ($title !== '') {
                $html .= '<h2 class="defesas-ime__heading">' . esc_html($title) . '</h2>';
            }

            if (empty($items)) {
                $html .= self::notice((string) $atts['vazio']);
                $html .= '</div>';
                return $html;
            }

            $instance = ++self::$instance;
            $html .= '<div class="defesas-ime__table-wrap">';
            $html .= '<table class="defesas-ime__table" aria-label="' . esc_attr($title !== '' ? $title : 'Próximas defesas') . '">';
            $html .= '<thead><tr>';
            $html .= '<th scope="col">Título</th>';
            $html .= '<th scope="col" class="defesas-ime__hide-sm">Autor</th>';
            $html .= '<th scope="col">Tipo</th>';
            $html .= '<th scope="col">Data</th>';
            $html .= '<th scope="col">Horário</th>';
            $html .= '<th scope="col" class="defesas-ime__hide-sm">Local</th>';
            $html .= '</tr></thead><tbody>';

            foreach ($items as $index => $defense) {
                $detail_id = 'defesas-ime-' . $instance . '-' . $index;
                $author = self::plain($defense['aluno']['nome'] ?? '');
                $local = self::plain($defense['local']['nome'] ?? '');
                $date = self::plain($defense['data'] ?? '');
                $time = self::plain($defense['horario'] ?? '');
                $type = self::defense_type($defense['nivel'] ?? '');
                $title_markup = self::title_markup($defense);

                if ($author === '') {
                    $author = 'Não informado';
                }

                if ($local === '') {
                    $local = 'Não informado';
                }

                if ($date === '') {
                    $date = 'A definir';
                }

                if ($time === '') {
                    $time = 'A definir';
                }

                $html .= '<tr class="defesas-ime__row">';
                $html .= '<td class="defesas-ime__cell defesas-ime__cell--title">';

                if ($show_details) {
                    $html .= '<button type="button" class="defesas-ime__toggle" data-eventos-ime-toggle="' . esc_attr($detail_id) . '" aria-expanded="false" aria-controls="' . esc_attr($detail_id) . '">';
                    $html .= '<span class="defesas-ime__title-text">' . $title_markup . '</span>';
                    $html .= '<span class="defesas-ime__chevron" aria-hidden="true">&#9662;</span>';
                    $html .= '</button>';
                } else {
                    $html .= '<span class="defesas-ime__title-text">' . $title_markup . '</span>';
                }

                $html .= '</td>';
                $html .= '<td class="defesas-ime__cell defesas-ime__hide-sm">' . esc_html($author) . '</td>';
                $html .= '<td class="defesas-ime__cell defesas-ime__center">' . esc_html($type) . '</td>';
                $html .= '<td class="defesas-ime__cell defesas-ime__center">' . esc_html($date) . '</td>';
                $html .= '<td class="defesas-ime__cell defesas-ime__center">' . esc_html($time) . '</td>';
                $html .= '<td class="defesas-ime__cell defesas-ime__hide-sm">' . esc_html($local) . '</td>';
                $html .= '</tr>';

                if ($show_details) {
                    $html .= '<tr class="defesas-ime__details" id="' . esc_attr($detail_id) . '" hidden>';
                    $html .= '<td colspan="6">' . self::render_details($defense) . '</td>';
                    $html .= '</tr>';
                }
            }

            $html .= '</tbody></table></div></div>';

            if ($show_details) {
                $html .= self::script();
            }

            return $html;
        }

        private static function fetch_defenses($endpoint, $cache_ttl)
        {
            $cache_key = 'eventos_ime_defesas_' . md5($endpoint . '|v1');

            if ($cache_ttl > 0) {
                $cached = get_transient($cache_key);

                if (is_array($cached)) {
                    return $cached;
                }
            }

            $args = apply_filters(
                'eventos_ime_defesas_http_args',
                array(
                    'timeout' => 10,
                    'redirection' => 3,
                    'sslverify' => true,
                    'limit_response_size' => 5 * 1024 * 1024,
                    'headers' => array(
                        'Accept' => 'application/json',
                    ),
                    'user-agent' => 'WordPress/' . get_bloginfo('version') . '; ' . home_url('/'),
                ),
                $endpoint
            );

            $response = wp_remote_get($endpoint, $args);

            if (is_wp_error($response)) {
                return self::fallback($cache_key, $response);
            }

            $status = (int) wp_remote_retrieve_response_code($response);

            if ($status !== 200) {
                return self::fallback(
                    $cache_key,
                    new WP_Error('eventos_ime_http', sprintf('HTTP %d', $status))
                );
            }

            $data = json_decode(wp_remote_retrieve_body($response), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return self::fallback(
                    $cache_key,
                    new WP_Error('eventos_ime_json', 'JSON inválido: ' . json_last_error_msg())
                );
            }

            if (!is_array($data) || !self::is_list($data)) {
                return self::fallback(
                    $cache_key,
                    new WP_Error('eventos_ime_json', 'Formato inesperado na resposta da API.')
                );
            }

            if ($cache_ttl > 0) {
                set_transient($cache_key, $data, $cache_ttl);
                set_transient($cache_key . '_backup', $data, max($cache_ttl, DAY_IN_SECONDS));
            }

            return $data;
        }

        private static function fallback($cache_key, $error)
        {
            $backup = get_transient($cache_key . '_backup');

            if (is_array($backup)) {
                return $backup;
            }

            return $error;
        }

        private static function render_details(array $defense)
        {
            $html = '<div class="defesas-ime__card">';
            $candidate = self::plain($defense['aluno']['nome'] ?? '');
            $sex = self::normalize($defense['aluno']['sexo'] ?? '');
            $candidate_label = $sex === 'f' ? 'Candidata:' : 'Candidato:';

            if ($candidate !== '') {
                $html .= self::field($candidate_label, esc_html($candidate), 'defesas-ime__mobile-only');
            }

            foreach (self::advisor_groups($defense) as $role => $names) {
                if (empty($names)) {
                    continue;
                }

                $label = $role . (count($names) > 1 ? 'es' : '') . ':';
                $html .= self::field($label, implode('<br>', array_map('esc_html', $names)));
            }

            $program = self::plain($defense['programa'] ?? '');
            $html .= self::field('Programa:', $program !== '' ? esc_html($program) : 'Não informado');

            $local = self::plain($defense['local']['nome'] ?? '');

            if ($local !== '') {
                $html .= self::field('Local:', esc_html($local), 'defesas-ime__mobile-only');
            }

            $link = self::plain($defense['link'] ?? '');

            if ($link !== '') {
                $url = esc_url($link);
                $link_html = $url !== ''
                    ? '<a href="' . $url . '" target="_blank" rel="noopener noreferrer">' . esc_html($link) . '</a>'
                    : esc_html($link);
            } else {
                $link_html = 'Não informado';
            }

            $html .= self::field('Link:', $link_html);

            $committee = self::render_committee($defense);

            if ($committee !== '') {
                $html .= '<div class="defesas-ime__panel">';
                $html .= '<div class="defesas-ime__panel-title">Banca</div>';
                $html .= '<div class="defesas-ime__panel-body">' . $committee . '</div>';
                $html .= '</div>';
            }

            $work = self::render_work($defense);

            if ($work !== '') {
                $work_title = self::is_masters($defense['nivel'] ?? '') ? 'Dissertação' : 'Tese';
                $html .= '<div class="defesas-ime__panel">';
                $html .= '<div class="defesas-ime__panel-title">' . esc_html($work_title) . '</div>';
                $html .= '<div class="defesas-ime__panel-body">' . $work . '</div>';
                $html .= '</div>';
            }

            return $html . '</div>';
        }

        private static function render_committee(array $defense)
        {
            $members = isset($defense['banca']['membros']) && is_array($defense['banca']['membros'])
                ? $defense['banca']['membros']
                : array();
            $groups = array();

            foreach ($members as $member) {
                if (!is_array($member)) {
                    continue;
                }

                $name = self::plain($member['nome'] ?? '');

                if ($name === '') {
                    continue;
                }

                if (!empty($member['staptp'])) {
                    $name .= ' (P)';
                }

                if (isset($member['instituicao']) && is_array($member['instituicao'])) {
                    $institution = self::plain($member['instituicao']['sigla'] ?? '');

                    if ($institution !== '') {
                        $name .= ' ' . $institution;
                    }
                }

                $role = self::plain($member['vinculo'] ?? '');

                if ($role === '') {
                    $role = 'Outros';
                }

                $groups[$role][] = $name;
            }

            $labels = array(
                'Presidente' => 'Presidente:',
                'Titular' => 'Titulares:',
                'Suplente' => 'Suplentes:',
                'Substituto' => 'Substitutos:',
            );
            $order = array_keys($labels);
            $html = '';

            foreach ($order as $role) {
                if (empty($groups[$role])) {
                    continue;
                }

                $html .= self::field($labels[$role], implode('<br>', array_map('esc_html', $groups[$role])));
                unset($groups[$role]);
            }

            foreach ($groups as $role => $names) {
                $html .= self::field($role . ':', implode('<br>', array_map('esc_html', $names)));
            }

            return $html;
        }

        private static function render_work(array $defense)
        {
            $work = isset($defense['trabalho']) && is_array($defense['trabalho'])
                ? $defense['trabalho']
                : array();
            $title = self::rich_inline($work['titulo'] ?? '');
            $abstract = self::rich_block($work['resumo'] ?? '');
            $keywords = self::plain($work['palavrasChave'] ?? '');

            if (
                trim(wp_strip_all_tags($title)) === ''
                && trim(wp_strip_all_tags($abstract)) === ''
                && $keywords === ''
            ) {
                return '';
            }

            $html = '';

            if (trim(wp_strip_all_tags($title)) !== '') {
                $html .= self::field('Título:', nl2br($title));
            }

            if (trim(wp_strip_all_tags($abstract)) !== '') {
                $html .= self::field('Resumo:', nl2br($abstract), 'defesas-ime__field--abstract');
            }

            if ($keywords !== '') {
                $html .= self::field('Palavras-chave:', nl2br(esc_html($keywords)));
            }

            return $html;
        }

        private static function advisor_groups(array $defense)
        {
            $groups = array(
                'Orientador' => array(),
                'Coorientador' => array(),
            );
            $advisors = isset($defense['aluno']['orientadores']) && is_array($defense['aluno']['orientadores'])
                ? $defense['aluno']['orientadores']
                : array();

            foreach ($advisors as $advisor) {
                if (!is_array($advisor)) {
                    continue;
                }

                $name = self::plain($advisor['nome'] ?? '');

                if ($name === '') {
                    continue;
                }

                $role = self::normalize($advisor['tipo'] ?? '');
                $key = strpos($role, 'coorientador') !== false ? 'Coorientador' : 'Orientador';
                $groups[$key][] = $name;
            }

            return $groups;
        }

        private static function field($label, $value_html, $extra_class = '')
        {
            $class = 'defesas-ime__field';

            if ($extra_class !== '') {
                $class .= ' ' . $extra_class;
            }

            return '<div class="' . esc_attr($class) . '">'
                . '<span class="defesas-ime__label">' . esc_html($label) . '</span>'
                . '<div class="defesas-ime__value">' . $value_html . '</div>'
                . '</div>';
        }

        private static function title_markup(array $defense)
        {
            $title = self::rich_inline($defense['trabalho']['titulo'] ?? '');

            return trim(wp_strip_all_tags($title)) === '' ? 'Sem título' : $title;
        }

        private static function defense_type($level)
        {
            return strpos(self::normalize($level), 'doutorado') !== false
                ? 'Defesa de Doutorado'
                : 'Defesa de Mestrado';
        }

        private static function is_masters($level)
        {
            return strpos(self::normalize($level), 'mestrado') !== false;
        }

        private static function to_timestamp(array $defense)
        {
            $date = self::plain($defense['data'] ?? '');
            $time = self::plain($defense['horario'] ?? '');

            if ($date === '') {
                return null;
            }

            $candidates = array();

            if ($time !== '') {
                $candidates[] = array('d/m/Y H:i:s', $date . ' ' . $time);
                $candidates[] = array('d/m/Y H:i', $date . ' ' . $time);
            }

            $candidates[] = array('d/m/Y', $date);

            foreach ($candidates as $candidate) {
                $parsed = DateTimeImmutable::createFromFormat('!' . $candidate[0], $candidate[1], self::timezone());

                if (!($parsed instanceof DateTimeImmutable)) {
                    continue;
                }

                $errors = DateTimeImmutable::getLastErrors();

                if ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) {
                    continue;
                }

                return $parsed->getTimestamp();
            }

            return null;
        }

        private static function timezone()
        {
            return function_exists('wp_timezone')
                ? wp_timezone()
                : new DateTimeZone('America/Sao_Paulo');
        }

        private static function split_filter($value)
        {
            $parts = preg_split('/\s*[,;]\s*/u', (string) $value);

            if (!is_array($parts)) {
                return array();
            }

            $parts = array_filter(array_map('trim', $parts), 'strlen');

            return array_values($parts);
        }

        private static function to_bool($value, $default)
        {
            if (is_bool($value)) {
                return $value;
            }

            $value = function_exists('sanitize_key')
                ? sanitize_key((string) $value)
                : strtolower(trim((string) $value));

            if ($value === '') {
                return $default;
            }

            return !in_array($value, array('0', 'nao', 'no', 'false', 'off', 'n'), true);
        }

        private static function contains_any($value, array $needles)
        {
            $value = self::normalize($value);

            foreach ($needles as $needle) {
                $needle = self::normalize($needle);

                if ($needle !== '' && strpos($value, $needle) !== false) {
                    return true;
                }
            }

            return false;
        }

        private static function equals_any($value, array $needles)
        {
            $value = self::normalize($value);

            foreach ($needles as $needle) {
                if ($value === self::normalize($needle)) {
                    return true;
                }
            }

            return false;
        }

        private static function normalize($value)
        {
            $value = self::plain($value);

            if (function_exists('remove_accents')) {
                $value = remove_accents($value);
            }

            return function_exists('mb_strtolower')
                ? mb_strtolower($value, 'UTF-8')
                : strtolower($value);
        }

        private static function plain($value)
        {
            $value = html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

            return trim(wp_strip_all_tags($value));
        }

        private static function rich_inline($value)
        {
            $value = html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

            return wp_kses(
                $value,
                array(
                    'b' => array(),
                    'strong' => array(),
                    'em' => array(),
                    'i' => array(),
                    'sub' => array(),
                    'sup' => array(),
                    'span' => array(),
                    'br' => array(),
                )
            );
        }

        private static function rich_block($value)
        {
            return wp_kses_post(html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        private static function is_list(array $value)
        {
            $index = 0;

            foreach ($value as $key => $item) {
                if ($key !== $index) {
                    return false;
                }

                $index++;
            }

            return true;
        }

        private static function notice($message, $detail = '')
        {
            $html = '<div class="defesas-ime__notice" role="status">' . esc_html($message);

            if ($detail !== '' && current_user_can('manage_options')) {
                $html .= '<div class="defesas-ime__debug">' . esc_html($detail) . '</div>';
            }

            return $html . '</div>';
        }

        private static function styles()
        {
            if (self::$styles_printed) {
                return '';
            }

            self::$styles_printed = true;

            return '<style id="eventos-ime-defesas-css">' . self::css() . '</style>';
        }

        private static function script()
        {
            if (self::$script_printed) {
                return '';
            }

            self::$script_printed = true;

            return '<script id="eventos-ime-defesas-js">' . self::js() . '</script>';
        }

        private static function css()
        {
            return <<<'CSS'
.defesas-ime{--di-border:#dee2e6;--di-head:rgba(0,0,0,.075);--di-text:#212529;--di-muted:#6c757d;--di-accent:#0d6efd;font-size:12px;line-height:1.45;color:var(--di-text)}
.defesas-ime *{box-sizing:border-box}
.defesas-ime__heading{text-align:center;margin:0 0 2rem;font-size:1.75rem;line-height:1.2;color:inherit}
.defesas-ime__table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch}
.defesas-ime__table{width:100%;border-collapse:collapse;margin:0;background:#fff}
.defesas-ime__table th,.defesas-ime__table td{border:1px solid var(--di-border);padding:.5rem .55rem;vertical-align:middle;text-align:left}
.defesas-ime__table thead th{background:var(--di-head);text-align:center;font-weight:700}
.defesas-ime__table tbody tr:hover{background:rgba(0,0,0,.03)}
.defesas-ime__cell--title{min-width:280px;width:55%}
.defesas-ime__center{text-align:center!important}
.defesas-ime__toggle{display:flex;width:100%;align-items:flex-start;justify-content:space-between;gap:.5rem;padding:0;border:0;background:transparent;color:inherit;font:inherit;text-align:left;cursor:pointer}
.defesas-ime__toggle:hover .defesas-ime__title-text{text-decoration:underline}
.defesas-ime__toggle:focus-visible{outline:2px solid var(--di-accent);outline-offset:2px}
.defesas-ime__chevron{flex:0 0 auto;color:var(--di-muted);font-size:10px;line-height:1.7;transition:transform .2s ease}
.defesas-ime__toggle[aria-expanded="true"] .defesas-ime__chevron{transform:rotate(180deg)}
.defesas-ime__details[hidden]{display:none!important}
.defesas-ime__details>td{padding:0!important;background:#fff}
.defesas-ime__card{padding:1rem;border-top:3px solid var(--di-head)}
.defesas-ime__field{display:grid;grid-template-columns:10rem minmax(0,1fr);gap:.15rem .75rem;padding:.3rem 0}
.defesas-ime__field--abstract{grid-template-columns:1fr}
.defesas-ime__field--abstract .defesas-ime__label{margin-bottom:.15rem}
.defesas-ime__label{font-weight:700}
.defesas-ime__value{min-width:0;overflow-wrap:anywhere}
.defesas-ime__value a{color:var(--di-accent);text-decoration:underline}
.defesas-ime__panel{border:1px solid var(--di-border);border-radius:4px;margin-top:1rem;overflow:hidden}
.defesas-ime__panel-title{background:#f8f9fa;border-bottom:1px solid var(--di-border);padding:.5rem .75rem;font-weight:700}
.defesas-ime__panel-body{padding:.55rem .75rem}
.defesas-ime__notice{border:1px solid var(--di-border);border-left:4px solid #ffc107;background:#fff9e6;padding:.75rem 1rem;border-radius:4px}
.defesas-ime__debug{margin-top:.5rem;font-size:11px;color:var(--di-muted)}
.defesas-ime__mobile-only{display:none}
@media (max-width:767.98px){.defesas-ime__table{font-size:11px}.defesas-ime__hide-sm{display:none}.defesas-ime__cell--title{width:auto;min-width:180px}.defesas-ime__field{grid-template-columns:1fr}.defesas-ime__mobile-only{display:grid}.defesas-ime__table th,.defesas-ime__table td{padding:.4rem}}
@media (prefers-reduced-motion:reduce){.defesas-ime__chevron{transition:none}}
CSS;
        }

        private static function js()
        {
            return <<<'JS'
(function(){if(window.eventosImeDefesas){return}window.eventosImeDefesas=true;document.addEventListener("click",function(event){var element=event.target;while(element&&element!==document){if(element.hasAttribute&&element.hasAttribute("data-eventos-ime-toggle")){var target=document.getElementById(element.getAttribute("data-eventos-ime-toggle"));if(!target){return}var expanded=element.getAttribute("aria-expanded")==="true";if(expanded){target.setAttribute("hidden","");element.setAttribute("aria-expanded","false")}else{target.removeAttribute("hidden");element.setAttribute("aria-expanded","true")}event.preventDefault();return}element=element.parentNode}})}());
JS;
        }
    }

    Eventos_IME_Proximas_Defesas::init();
}
