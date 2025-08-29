<?php
/**
 * Plugin Name: Jukebox do Boteco
 * Description: Um jukebox virtual
 * Version: 1.0
 * Author: Fabiano Monteiro
 */

register_activation_hook(__FILE__, 'jb_create_table');
add_action('init', 'jb_register_shortcode');
add_action('admin_menu', 'jb_add_admin_page');
add_action('wp_enqueue_scripts', 'jb_enqueue_scripts');
add_action('wp_ajax_jb_vote', 'jb_handle_vote');
add_action('wp_ajax_nopriv_jb_vote', 'jb_handle_vote');

function jb_create_table() {
    global $wpdb;
    $table = $wpdb->prefix . 'jukebox';
    $sql = "CREATE TABLE IF NOT EXISTS $table (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        band VARCHAR(255) NOT NULL,
        youtube_url TEXT NOT NULL,
        votes INT DEFAULT 0,
        added_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) DEFAULT CHARSET=utf8;";
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}

function jb_register_shortcode() {
    add_shortcode('jukebox_boteco', 'jb_render_playlist');
}

function jb_render_playlist() {
    global $wpdb;
    $table = $wpdb->prefix . 'jukebox';
    $musics = $wpdb->get_results("SELECT * FROM $table ORDER BY votes DESC, added_at DESC");

    ob_start();
    echo '<div class="jb-playlist">';
    foreach ($musics as $m) {
        echo "<div class='jb-music'>
                <h3>" . esc_html($m->title) . " - " . esc_html($m->band) . "</h3>
                <iframe width='300' height='170' src='" . esc_url($m->youtube_url) . "' frameborder='0' allowfullscreen></iframe>
                <p>Votos: <span id='votes-{$m->id}'>{$m->votes}</span></p>
                <button onclick='jbVote({$m->id})'>Votar</button>
              </div>";
    }
    echo '</div>';
    return ob_get_clean();
}

function jb_add_admin_page() {
    add_menu_page('Jukebox do Boteco', 'Jukebox Boteco', 'manage_options', 'jb-admin', 'jb_admin_page');
}

function jb_admin_page() {
    global $wpdb;
    $table = $wpdb->prefix . 'jukebox';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $wpdb->insert($table, [
            'title' => sanitize_text_field($_POST['title']),
            'band' => sanitize_text_field($_POST['band']),
            'youtube_url' => esc_url_raw($_POST['youtube_url'])
        ]);
        echo "<div class='updated'><p>Música adicionada!</p></div>";
    }

    ?>
    <div class="wrap">
        <h1>Adicionar Música ao Jukebox</h1>
        <form method="post">
            <input name="title" placeholder="Título" required><br><br>
            <input name="band" placeholder="Banda" required><br><br>
            <input name="youtube_url" placeholder="URL do YouTube" required><br><br>
            <button type="submit" class="button button-primary">Salvar</button>
        </form>
    </div>
    <?php
}

function jb_enqueue_scripts() {
    wp_enqueue_script('jb-vote', plugins_url('js/vote.js', __FILE__), ['jquery'], null, true);
    wp_localize_script('jb-vote', 'jb_ajax', [
        'ajaxurl' => admin_url('admin-ajax.php')
    ]);
    wp_enqueue_style('jb-style', plugins_url('css/style.css', __FILE__));
}

function jb_handle_vote() {
    global $wpdb;
    $table = $wpdb->prefix . 'jukebox';
    $id = intval($_POST['id']);
    $wpdb->query($wpdb->prepare("UPDATE $table SET votes = votes + 1 WHERE id = %d", $id));
    $votes = $wpdb->get_var($wpdb->prepare("SELECT votes FROM $table WHERE id = %d", $id));
    wp_send_json(['success' => true, 'votes' => $votes]);
}