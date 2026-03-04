<?php
/**
 * Plugin Name: Closed Domains
 * Description: Управление закрытыми доменами и редиректами. Блокирует доступ к указанным доменам и настраивает перенаправления.
 * Version: 1.0.0
 * Author: Gild
 * License: GPL v2 or later
 * Requires at least: 5.0
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) {
    exit;
}

// === Подпункт "Управление доменами" в меню "Кастомные плагины" ===
function closed_domains_admin_menu() {
    add_submenu_page(
        'custom-plugins',                // Родительское меню ("Кастомные плагины")
        'Управление доменами',          // Заголовок страницы (<title>)
        'Управление доменами',          // Текст пункта в подменю
        'manage_options',               // Права доступа
        'domains-settings',             // Слаг страницы (admin.php?page=domains-settings)
        'closed_domains_settings_page'  // Callback, который выведет содержимое страницы
    );
}
add_action('admin_menu', 'closed_domains_admin_menu');

// Страница настроек
function closed_domains_settings_page() {
    // Сохраняем настройки если форма отправлена
    if (isset($_POST['submit'])) {
        check_admin_referer('closed_domains_update');
        
        // Сохраняем закрытые домены
        $closed_domains = sanitize_textarea_field($_POST['closed_domains']);
        $closed_domains = explode("\n", $closed_domains);
        $closed_domains = array_map('trim', $closed_domains);
        $closed_domains = array_filter($closed_domains);
        update_option('closed_domains_list', $closed_domains);
        
        // Сохраняем редиректы
        $redirects = [];
        if (!empty($_POST['redirect_from']) && !empty($_POST['redirect_to'])) {
            $from = $_POST['redirect_from'];
            $to = $_POST['redirect_to'];
            
            foreach ($from as $key => $value) {
                if (!empty($value) && !empty($to[$key])) {
                    $redirects[sanitize_text_field($value)] = esc_url_raw($to[$key]);
                }
            }
        }
        update_option('domain_redirects', $redirects);
        
        echo '<div class="notice notice-success"><p>Настройки сохранены!</p></div>';
    }
    
    // Получаем текущие настройки
    $closed_domains = get_option('closed_domains_list', []);
    $redirects = get_option('domain_redirects', []);
    ?>
    <div class="wrap">
        <h1>Управление доменами</h1>
        
        <form method="post">
            <?php wp_nonce_field('closed_domains_update'); ?>
            
            <h2>Закрытые домены</h2>
            <p>Укажите домены (по одному на строку), которые должны быть заблокированы:</p>
            <textarea name="closed_domains" rows="10" cols="50" style="width:100%;"><?php echo implode("\n", $closed_domains); ?></textarea>
            
            <h2>Редиректы</h2>
            <div id="redirects-container">
                <?php if (!empty($redirects)): ?>
                    <?php foreach ($redirects as $from => $to): ?>
                        <div class="redirect-row">
                            <input type="text" name="redirect_from[]" value="<?php echo esc_attr($from); ?>" placeholder="Откуда (домен)">
                            <input type="text" name="redirect_to[]" value="<?php echo esc_attr($to); ?>" placeholder="Куда (URL)">
                            <button type="button" class="button remove-redirect">Удалить</button>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <button type="button" id="add-redirect" class="button">Добавить редирект</button>
            
            <?php submit_button(); ?>
        </form>
    </div>
    
    <script>
    jQuery(document).ready(function($) {
        $('#add-redirect').click(function() {
            $('#redirects-container').append(`
                <div class="redirect-row">
                    <input type="text" name="redirect_from[]" placeholder="Откуда (домен)">
                    <input type="text" name="redirect_to[]" placeholder="Куда (URL)">
                    <button type="button" class="button remove-redirect">Удалить</button>
                </div>
            `);
        });
        
        $(document).on('click', '.remove-redirect', function() {
            $(this).closest('.redirect-row').remove();
        });
    });
    </script>
    <style>
    .redirect-row {
        margin-bottom: 10px;
        display: flex;
        gap: 10px;
    }
    .redirect-row input[type="text"] {
        flex: 1;
    }
    </style>
    <?php
}

// Функция проверки доменного имени (обновленная)
function check_closed_domains() {
    $closed_domains = get_option('closed_domains_list', []);
    $redirects = get_option('domain_redirects', []);
    
    $current_domain = $_SERVER['HTTP_HOST'];
    
    // Проверяем редиректы
    if (isset($redirects[$current_domain])) {
        wp_redirect($redirects[$current_domain], 301);
        exit;
    }
    
    // Проверяем закрытые домены
    if (in_array($current_domain, $closed_domains)) {
        echo '<h1>Этот сайт временно недоступен.</h1>';
        exit();
    }
}
add_action('init', 'check_closed_domains');