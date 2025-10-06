<?php

/**
 * Description of EmpMain
 * This is main class of Event Manager Pro Plugin we will include all functionality inside this main.
 * @author Kajal Jatav
 */
class EmpMain {

    private $postType = "event";
    private $textDomain = "event-manager-pro";
    private $nonce = "event-manager-pro";

    /** Main class constructor START ** */
    public function __construct() {

        /** Enqueue Scripts and styles* */
        add_action("wp_enqueue_scripts", [$this, "enqueueStylesScripts"]);

        /** Register event manager post* */
        add_action("init", [$this, "registerPost"]);
        add_action('add_meta_boxes', [$this, "metaBoxes"]);
        add_action('save_post', [$this, "savePostMeta"]);

        /** Register event manager shortcode* */
        add_shortcode("event_manager", [$this, "registerShortCode"]);

        /** Ajax Filter for date and locations* */
        add_action("wp_ajax_getEventsdateLocations", [$this, "getEventsdateLocations"]);
        add_action("wp_ajax_nopriv_getEventsdateLocations", [$this, "getEventsdateLocations"]);

        /** Register event manager endpoint* */
        add_action("rest_api_init", [$this, "regsiterRestEndPoint"]);
    }

    /** Main class constructor END ** */

    /** Plugin Activation START* */
    public function pluginActivation() {
        error_log("Event Maganer plugin has been activated.");
    }

    /** Plugin Activation END* */

    /** Plugin Deactivation START* */
    public function pluginDeactivation() {
        error_log("Event Maganer plugin has been deactivated.");
    }

    /** Plugin Deactivation END* */

    /** Enqueue Scripts START ** */
    public function enqueueStylesScripts() {
        wp_enqueue_style("event-manager-bootstrap", "https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css");

        wp_enqueue_style($this->textDomain, EMP_PLUGIN_URL . "assets/css/styles.css", [], 1.0, "all");

        wp_enqueue_script($this->textDomain, EMP_PLUGIN_URL . "assets/js/scripts.js", ["jquery"], 1.0);

        wp_localize_script($this->textDomain, 'eventManger', [
            "ajaxUrl" => admin_url('admin-ajax.php'),
            "nonce" => wp_create_nonce($this->nonce),
            "action" => 'getEventsdateLocations'
        ]);
    }

    /** Enqueue Scripts End ** */

    /** Register event manger custom post START ** */
    public function registerPost() {
        $args = array(
            'labels' => array(
                'name' => __('Events', $this->textDomain),
                'singular_name' => __('Event', $this->textDomain),
            ),
            'public' => true,
            'has_archive' => true,
            'show_in_rest' => true,
            'supports' => array('title', 'editor', 'thumbnail'),
        );
        register_post_type($this->postType, $args);
    }

    /**
     * Add meta box to the post editor screen.
     */
    function metaBoxes() {
        add_meta_box(
                "location",
                __('Location', $this->textDomain),
                [$this, 'metaBoxCallback'],
                $this->postType,
                'advanced', 'high'
        );
    }

    /**
     * Callback function to display meta box content.
     */
    function metaBoxCallback($post) {
        /** Add a nonce field for security * */
        wp_nonce_field('save_custom_meta', 'event_manager_meta_nonce');
        $postId = $post->ID;
        /** Get current value of the meta field * */
        $date = sanitize_text_field(get_post_meta($postId, 'event_date', true));
        $location = sanitize_text_field(get_post_meta($postId, 'location', true));
        $organizerName = sanitize_text_field(get_post_meta($postId, 'organizer_name', true));
        /** Display date input field * */
        echo '<label for="my_custom_field">Event Date:</label>';
        echo '<input type="date" id="event_date" name="event_date" value="' . esc_attr($date) . '" size="25" />';

        /** Display location input field * */
        echo '<label for="my_custom_field">Location:</label>';
        echo '<input type="text" id="location" name="location" value="' . esc_attr($location) . '" size="25" />';

        /** Display organizer name input field * */
        echo '<label for="organizer_name">Organizer Name:</label>';
        echo '<input type="text" id="organizer_name" name="organizer_name" value="' . esc_attr($organizerName) . '" size="25" />';
    }

    /** Save events post meta location, organizer name and date* */
    function savePostMeta($postId) {
        // Check if our nonce is set and verified
        if (!isset($_POST['event_manager_meta_nonce']) || !wp_verify_nonce($_POST['event_manager_meta_nonce'], 'save_custom_meta')) {
            return;
        }

        // Check if the current user has permission to edit the post
        if (!current_user_can('edit_post', $postId)) {
            return;
        }

        // Check if it's an autosave
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        // Check if the post type is the one we're interested in
        if (isset($_POST['post_type']) && $this->postType == $_POST['post_type']) { // Replace 'post' with your custom post type if needed
            if (!current_user_can('edit_post', $postId)) {
                return;
            }
        } else {
            if (!current_user_can('edit_page', $postId)) {
                return;
            }
        }

        // Save the custom field value
        if (isset($_POST['event_date'])) {
            $new_value = sanitize_text_field($_POST['event_date']); // Sanitize the input
            update_post_meta($postId, 'event_date', $new_value);
        }
        if (isset($_POST['organizer_name'])) {
            $new_value = sanitize_text_field($_POST['organizer_name']); // Sanitize the input
            update_post_meta($postId, 'organizer_name', $new_value);
        }
        if (isset($_POST['location'])) {
            $new_value = sanitize_text_field($_POST['location']); // Sanitize the input
            update_post_meta($postId, 'location', $new_value);
        }
    }

    /** Register event manger Shortcode START ** */
    public function registerShortCode($atts) {
        ob_start();
        include_once EMP_PLUGIN_DIR . 'includes/templates/shortcode.php';
        $output = ob_get_clean();
        return $output;
    }

    /** Register event manger Shortcode END ** */

    /** Ajax Filter START* */
    public function getEventsdateLocations() {
        if (!wp_verify_nonce($_POST['nonce'], $this->nonce)) {
            wp_send_json_error("Nonce verification failed!");
        }

        $meta = [];
        if (isset($_POST['date']) && !empty($_POST['date'])) {
            $meta[] = array(
                'key' => 'event_date', // The meta key (custom field name)
                'value' => sanitize_text_field($_POST['date']), // The value to compare against
                'compare' => '=', // The comparison operator (equals)
            );
        }

        if (isset($_POST['location']) && !empty($_POST['location'])) {
            $meta[] = array(
                'key' => 'location', // The meta key (custom field name)
                'value' => sanitize_text_field($_POST['location']), // The value to compare against
                'compare' => '=', // The comparison operator (equals)
            );
        }
        $events = new WP_Query([
            "post_type" => "event",
            "posts_per_page" => -1,
            'meta_query' => array(
                'relation' => 'AND',
                $meta
            )
        ]);
        $html = '<div class="row">';
        if ($events->have_posts()) :
            while ($events->have_posts()) : $events->the_post();
                $image = get_the_post_thumbnail_url(get_the_ID(), "medium");
                $date = sanitize_text_field(get_post_meta(get_the_ID(), 'event_date', true));
                $location = sanitize_text_field(get_post_meta(get_the_ID(), 'location', true));
                $organizerName = sanitize_text_field(get_post_meta(get_the_ID(), 'organizer_name', true));
                $html .= '<div class="col-lg-3 card mx-3" style="width: 18rem;">';
                if (!empty($image)) {
                    $html .= '<img class="card-img-top" src="' . $image . '" alt="' . get_the_title() . '">';
                }
                $html .= '<div class="card-body">';
                $html .= '<h2>' . get_the_title() . '</h2>';
                $html .= ' <p> <strong>Date: </strong>' . $date . '</p>';
                $html .= ' <p> <strong>Location: </strong>' . $location . '</p>';
                $html .= ' <p> <strong>Organizer Name: </strong>' . $organizerName . '</p>';
                $html .= '</div>';
                $html .= ' </div>';
                $html .= '</div>';
            endwhile;

        else:
            $html .= '<div class="col-lg-3 card mx-3" style="width: 18rem;">';
            $html .= '<div class="card">';
            $html .= '<h2>Events Not Found!</h2>';
            $html .= '</div>';
            $html .= '</div>';
        endif;
        $html .= '</div>';
        wp_send_json(["success" => true, "html" => $html]);
    }

    /** Ajax Filter End* */

    /** Register event manger Rest EndPoint START ** */
    public function regsiterRestEndPoint() {
        register_rest_route('event-manager/v1', '/events/', array(
            'methods' => 'GET',
            'callback' => [$this, 'getAllEvents'],
            'permission_callback' => '__return_true',
        ));
    }

    public function getAllEvents() {
        $eventsQ = new WP_Query(
                [
            "post_type" => "event",
            "posts_per_page" => -1
                ]
        );
        $events = [];
        if ($eventsQ->have_posts()):
            $i = 0;
            while ($eventsQ->have_posts()) : $eventsQ->the_post();
                $events[$i]['id'] = get_the_ID();
                $events[$i]['event_name'] = get_the_title();
                $events[$i]['image_url'] = get_the_post_thumbnail_url(get_the_ID(), "medium");
                $events[$i]['date'] = sanitize_text_field(get_post_meta(get_the_ID(), 'event_date', true));
                $events[$i]['location'] = sanitize_text_field(get_post_meta(get_the_ID(), 'location', true));
                $events[$i]['organizer_name'] = sanitize_text_field(get_post_meta(get_the_ID(), 'organizer_name', true));
                $i++;
            endwhile;
        endif;
        return rest_ensure_response($events);
    }

    /** Register event manger Rest EndPoint END ** */
}
