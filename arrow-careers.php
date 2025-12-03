<?php
/**
 * Plugin Name: Arrow Careers
 * Description: Job listings with custom fields and a shortcode for the Careers page.
 * Author: Arrow Engineering
 * Version: 1.6.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // No direct access.
}

class Arrow_Careers_Plugin {

    public function __construct() {
        // Register Job post type
        add_action( 'init', [ $this, 'register_job_cpt' ] );

        // Meta box with job fields
        add_action( 'add_meta_boxes', [ $this, 'add_job_metabox' ] );
        add_action( 'save_post', [ $this, 'save_job_metabox' ] );

        // Shortcode to list jobs / or show form if none
        add_shortcode( 'arrow_jobs', [ $this, 'jobs_shortcode' ] );

        // Front-end CSS
        add_action( 'wp_head', [ $this, 'output_frontend_css' ] );
    }

    /**
     * Output CSS for jobs on the front-end.
     */
    public function output_frontend_css() {
        if ( is_admin() ) {
            return;
        }
        ?>
        <style>
        .arrow-jobs-list {
            max-width: 900px;
            margin: 0 auto 40px;
        }

        .arrow-job-item {
            border-radius: 12px;
            margin-bottom: 22px;
            overflow: hidden;
            background: #ffffff;
            border: 1px solid #dde3ec;
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.06);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        .arrow-job-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.10);
        }

        .arrow-job-toggle {
            width: 100%;
            text-align: left;
            border: 0;
            padding: 14px 22px;
            font-size: 16px;
            font-weight: 600;
            background: linear-gradient(90deg, #0b5ea8, #0271c7);
            color: #ffffff;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .arrow-job-toggle:focus {
            outline: none;
        }

        /* Arrow icon */
        .arrow-job-toggle::after {
            content: '\25BC';
            font-size: 13px;
            margin-left: 12px;
            transition: transform 0.2s ease;
            opacity: 0.9;
        }

        .arrow-job-item.is-open .arrow-job-toggle::after {
            transform: rotate(180deg);
        }

        /* Make open state a bit lighter */
        .arrow-job-item.is-open .arrow-job-toggle {
            background: linear-gradient(90deg, #074a84, #005fa9);
        }

        .arrow-job-details {
            padding: 18px 22px 20px;
            display: none;
            background: #f8fafc;
            border-top: 1px solid #dde3ec;
        }

        .arrow-job-item.is-open .arrow-job-details {
            display: block;
        }

        .arrow-job-details p {
            margin: 0 0 8px;
            line-height: 1.5;
            color: #222b3a;
        }

        .arrow-job-details ul {
            margin: 4px 0 12px 20px;
        }

        .arrow-job-details li {
            margin-bottom: 4px;
        }

        .arrow-job-details strong {
            color: #111827;
        }

        .arrow-no-jobs-box {
            max-width: 900px;
            margin: 0 auto 20px;
            padding: 18px 20px;
            border-radius: 10px;
            background: #f6f7f9;
            border: 1px solid #e1e4ea;
            text-align: center;
        }

        .arrow-jobs-form {
            max-width: 900px;
            margin: 0 auto 40px;
        }
        /* No-jobs box + form spacing fixes */
        .arrow-no-jobs-box {
            max-width: 900px;
            margin: 0 auto 0 !important; /* NO bottom gap */
            padding: 18px 20px;
            border-radius: 10px;
            background: #f6f7f9;
            border: 1px solid #e1e4ea;
            text-align: center;
        }

        .arrow-jobs-form {
            max-width: 900px;
            margin: 0 auto 40px !important; /* remove top, keep bottom */
            padding-top: 0 !important;
        }

        /* Remove any top margin CF7 might add inside our wrapper */
        .arrow-jobs-form .wpcf7,
        .arrow-jobs-form .wpcf7-form {
            margin-top: 0 !important;
        }
        </style>
        <?php
    }

    /**
     * Register the "Job" custom post type.
     */
    public function register_job_cpt() {
        $labels = [
            'name'               => 'Jobs',
            'singular_name'      => 'Job',
            'menu_name'          => 'Jobs',
            'name_admin_bar'     => 'Job',
            'add_new'            => 'Add New',
            'add_new_item'       => 'Add New Job',
            'new_item'           => 'New Job',
            'edit_item'          => 'Edit Job',
            'view_item'          => 'View Job',
            'all_items'          => 'All Jobs',
            'search_items'       => 'Search Jobs',
            'not_found'          => 'No jobs found.',
            'not_found_in_trash' => 'No jobs found in Trash.',
        ];

        $args = [
            'labels'             => $labels,
            'public'             => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'menu_icon'          => 'dashicons-id',
            'supports'           => [ 'title' ], // only title – main content uses meta fields
            'has_archive'        => false,
            'rewrite'            => [ 'slug' => 'jobs' ],
            'show_in_rest'       => false, // classic editor for meta box
        ];

        register_post_type( 'arrow_job', $args );
    }

    /**
     * Add the main "Job Details" meta box.
     */
    public function add_job_metabox() {
        add_meta_box(
            'arrow_job_details',
            'Job Details',
            [ $this, 'render_job_metabox' ],
            'arrow_job',
            'normal',
            'high'
        );
    }

    /**
     * Render all job fields in the meta box (with rich text editors).
     */
    public function render_job_metabox( $post ) {
        wp_nonce_field( 'arrow_save_job_details', 'arrow_job_nonce' );

        $company          = get_post_meta( $post->ID, '_job_company', true );
        $about            = get_post_meta( $post->ID, '_job_about', true );
        $responsibilities = get_post_meta( $post->ID, '_job_responsibilities', true );
        $experience       = get_post_meta( $post->ID, '_job_experience', true );
        $skills           = get_post_meta( $post->ID, '_job_skills', true );
        $attitude         = get_post_meta( $post->ID, '_job_attitude', true );
        $offer            = get_post_meta( $post->ID, '_job_offer', true );
        $apply            = get_post_meta( $post->ID, '_job_apply', true );
        ?>

        <p>
            <label><strong>Company</strong></label><br>
            <input type="text" name="job_company" value="<?php echo esc_attr( $company ); ?>" style="width:100%;">
        </p>

        <p><strong>About the Role (text only, no label):</strong></p>
        <?php
        wp_editor(
            $about,
            'job_about',
            [
                'textarea_name' => 'job_about',
                'media_buttons' => false,
                'textarea_rows' => 4,
                'tinymce'       => true,
                'quicktags'     => true,
            ]
        );

        echo '<p><strong>Key Responsibilities (list is fine):</strong></p>';
        wp_editor(
            $responsibilities,
            'job_responsibilities',
            [
                'textarea_name' => 'job_responsibilities',
                'media_buttons' => false,
                'textarea_rows' => 6,
                'tinymce'       => true,
                'quicktags'     => true,
            ]
        );

        echo '<p><strong>Experience (ONLY the sentence, no “Experience:” label):</strong></p>';
        wp_editor(
            $experience,
            'job_experience',
            [
                'textarea_name' => 'job_experience',
                'media_buttons' => false,
                'textarea_rows' => 3,
                'tinymce'       => true,
                'quicktags'     => true,
            ]
        );

        echo '<p><strong>Skills (ONLY the sentence, no “Skills:” label):</strong></p>';
        wp_editor(
            $skills,
            'job_skills',
            [
                'textarea_name' => 'job_skills',
                'media_buttons' => false,
                'textarea_rows' => 3,
                'tinymce'       => true,
                'quicktags'     => true,
            ]
        );

        echo '<p><strong>The Right Attitude (ONLY the sentence):</strong></p>';
        wp_editor(
            $attitude,
            'job_attitude',
            [
                'textarea_name' => 'job_attitude',
                'media_buttons' => false,
                'textarea_rows' => 3,
                'tinymce'       => true,
                'quicktags'     => true,
            ]
        );

        echo '<p><strong>What We Offer You (list is fine):</strong></p>';
        wp_editor(
            $offer,
            'job_offer',
            [
                'textarea_name' => 'job_offer',
                'media_buttons' => false,
                'textarea_rows' => 5,
                'tinymce'       => true,
                'quicktags'     => true,
            ]
        );

        echo '<p><strong>How to Apply (sentence or email instructions):</strong></p>';
        wp_editor(
            $apply,
            'job_apply',
            [
                'textarea_name' => 'job_apply',
                'media_buttons' => false,
                'textarea_rows' => 3,
                'tinymce'       => true,
                'quicktags'     => true,
            ]
        );
    }

    /**
     * Save all job fields when the post is saved.
     */
    public function save_job_metabox( $post_id ) {

        if ( ! isset( $_POST['arrow_job_nonce'] ) ||
             ! wp_verify_nonce( $_POST['arrow_job_nonce'], 'arrow_save_job_details' ) ) {
            return;
        }

        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        if ( isset( $_POST['post_type'] ) && 'arrow_job' === $_POST['post_type'] ) {
            $fields = [
                'job_company'          => '_job_company',
                'job_about'            => '_job_about',
                'job_responsibilities' => '_job_responsibilities',
                'job_experience'       => '_job_experience',
                'job_skills'           => '_job_skills',
                'job_attitude'         => '_job_attitude',
                'job_offer'            => '_job_offer',
                'job_apply'            => '_job_apply',
            ];

            foreach ( $fields as $field => $meta_key ) {
                if ( isset( $_POST[ $field ] ) ) {
                    update_post_meta(
                        $post_id,
                        $meta_key,
                        wp_kses_post( $_POST[ $field ] )
                    );
                }
            }
        }
    }

    /**
     * Shortcode: [arrow_jobs]
     * - If jobs exist: show list of collapsible job blocks
     * - If no jobs: show "no vacancies" text + CV form
     */
    public function jobs_shortcode( $atts = [] ) {
        $atts = shortcode_atts(
            [
                'posts_per_page' => -1,
            ],
            $atts,
            'arrow_jobs'
        );

        $q = new WP_Query( [
            'post_type'      => 'arrow_job',
            'post_status'    => 'publish',
            'posts_per_page' => intval( $atts['posts_per_page'] ),
            'orderby'        => 'date',
            'order'          => 'DESC',
        ] );

        ob_start();

        // If we HAVE jobs – show them
        if ( $q->have_posts() ) {

            echo '<div class="arrow-jobs-list">';

            $index = 0;

            while ( $q->have_posts() ) {
                $q->the_post();

                $company          = get_post_meta( get_the_ID(), '_job_company', true );
                $about            = get_post_meta( get_the_ID(), '_job_about', true );
                $responsibilities = get_post_meta( get_the_ID(), '_job_responsibilities', true );
                $experience       = get_post_meta( get_the_ID(), '_job_experience', true );
                $skills           = get_post_meta( get_the_ID(), '_job_skills', true );
                $attitude         = get_post_meta( get_the_ID(), '_job_attitude', true );
                $offer            = get_post_meta( get_the_ID(), '_job_offer', true );
                $apply            = get_post_meta( get_the_ID(), '_job_apply', true );

                // First job open by default
                $open_class = ( $index === 0 ) ? ' is-open' : '';

                echo '<div class="arrow-job-item' . $open_class . '">';

                // Clickable header (job title)
                echo '<button type="button" class="arrow-job-toggle">';
                echo esc_html( get_the_title() );
                echo '</button>';

                // Details (hidden until clicked)
                echo '<div class="arrow-job-details">';

                echo '<p><strong>Job Title:</strong> ' . esc_html( get_the_title() ) . '</p>';

                if ( $company ) {
                    echo '<p><strong>Company:</strong> ' . esc_html( $company ) . '</p>';
                }

                if ( $about ) {
                    echo '<p><strong>About the Role:</strong> ' . wp_kses_post( $about ) . '</p>';
                }

                if ( $responsibilities ) {
                    echo '<p><strong>Key Responsibilities:</strong></p>';
                    echo wpautop( $responsibilities );
                }

                if ( $experience || $skills || $attitude ) {
                    echo '<p><strong>What we need from you:</strong></p>';
                    echo '<ul>';

                    if ( $experience ) {
                        echo '<li><strong>Experience:</strong> ' . wp_kses_post( $experience ) . '</li>';
                    }

                    if ( $skills ) {
                        echo '<li><strong>Skills:</strong> ' . wp_kses_post( $skills ) . '</li>';
                    }

                    if ( $attitude ) {
                        echo '<li><strong>The Right Attitude:</strong> ' . wp_kses_post( $attitude ) . '</li>';
                    }

                    echo '</ul>';
                }

                if ( $offer ) {
                    echo '<p><strong>What We Offer You:</strong></p>';
                    echo wpautop( $offer );
                }

                if ( $apply ) {
                    echo '<p><strong>How to Apply:</strong> ' . wp_kses_post( $apply ) . '</p>';
                }

                echo '</div>'; // .arrow-job-details
                echo '</div>'; // .arrow-job-item

                $index++;
            }

            echo '</div>'; // .arrow-jobs-list

            // Simple JS to toggle blocks
            echo '<script>
            (function(){
                function initArrowJobs(){
                    var items = document.querySelectorAll(".arrow-job-item");
                    items.forEach(function(item){
                        var btn = item.querySelector(".arrow-job-toggle");
                        if(!btn) return;
                        btn.addEventListener("click", function(){
                            item.classList.toggle("is-open");
                        });
                    });
                }
                if (document.readyState === "loading") {
                    document.addEventListener("DOMContentLoaded", initArrowJobs);
                } else {
                    initArrowJobs();
                }
            })();
            </script>';

        } else {
            // NO jobs – show your "no vacancies" message + form
            echo '<div class="arrow-no-jobs-box">';
            echo '<p>We don’t have any open positions at the moment.</p>';
            echo '<p>However, we are always interested in hearing from talented individuals.</p>';
            echo '<p>You can still send us your CV, and we will keep it on file for future opportunities.</p>';
            echo '</div>';

            // 👉 Replace the ID/title with your real Contact Form 7 shortcode
            echo '<div class="arrow-jobs-form">';
            echo do_shortcode( '[contact-form-7 id="1234" title="Careers Form"]' );
            echo '</div>';
        }

        wp_reset_postdata();

        return ob_get_clean();
    }
}

new Arrow_Careers_Plugin();
