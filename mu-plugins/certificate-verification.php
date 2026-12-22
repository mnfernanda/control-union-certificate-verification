<?php
/**
 * Separate Certificate verification system.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action(
    'init',
    function () {
        register_post_type(
            'certificate',
            array(
                'labels' => array(
                    'name'          => 'Certificate',
                    'singular_name' => 'Certificate',
                    'menu_name'     => 'Certificate',
                    'add_new'       => 'Tambah Baru',
                    'add_new_item'  => 'Tambah Certificate',
                    'edit_item'     => 'Edit Certificate',
                    'new_item'      => 'Certificate Baru',
                    'view_item'     => 'Lihat Certificate',
                    'search_items'  => 'Cari Certificate',
                    'not_found'     => 'Certificate tidak ditemukan',
                    'all_items'     => 'Semua Certificate',
                ),
                'public'       => true,
                'show_ui'      => true,
                'show_in_menu' => true,
                'show_in_rest' => true,
                'has_archive'  => true,
                'rewrite'      => array( 'slug' => 'certificate' ),
                'menu_position'=> 6,
                'menu_icon'    => 'dashicons-awards',
                'supports'     => array( 'title' ),
            )
        );
    }
);

add_action(
    'after_switch_theme',
    function () {
        flush_rewrite_rules();
    }
);

// One schema is shared by the editor, CSV and public result.
function cu_certificate_fields() {
    return array(
        'Certificate details' => array(
            'certificate_holder' => array( 'Certificate holder', 'text' ),
            'certificate_number' => array( 'Certificate ID', 'text', 'Certificate Number' ),
            'training_title' => array( 'Training programme', 'text', 'Training Title' ),
            'completion_date' => array( 'Training completion date', 'date' ),
            'issuance_date' => array( 'Certificate issue date', 'date', 'Certificate Issuance Date' ),
            'expiry_date' => array( 'Certificate expiry date', 'date', 'Certificate Expiry Date' ),
            'training_provider' => array( 'Training provider', 'text', null, 'Control Union Academy' ),
            'training_location' => array( 'Training location', 'text' ),
        ),
        'Training programme profile' => array(
            'programme_profile' => array( 'Programme profile', 'textarea' ),
            'training_objectives' => array( 'Training objectives', 'list' ),
            'training_duration' => array( 'Training duration', 'text' ),
            'admission_requirements' => array( 'Admission requirements', 'list' ),
            'prerequisite_knowledge' => array( 'Prerequisite knowledge or experience', 'list' ),
        ),
        'Competency and assessment' => array(
            'examination_components' => array( 'Examination components', 'list' ),
            'assessment_methodology' => array( 'Assessment methodology', 'textarea' ),
            'required_competencies' => array( 'Required competencies', 'list' ),
            'skills_developed' => array( 'Skills developed', 'list' ),
            'learning_outcomes' => array( 'Learning outcomes', 'list' ),
        ),
        'Recertification' => array(
            'recertification_intro' => array( 'Recertification intro', 'textarea' ),
            'recertification_requirements' => array( 'Requirements', 'list' ),
            'refresher_training' => array( 'Refresher training', 'textarea' ),
            'examination_reassessment' => array( 'Examination or reassessment', 'textarea' ),
            'continuing_professional_development' => array( 'Continuing Professional Development', 'textarea' ),
            'application_process' => array( 'Application process', 'textarea' ),
        ),
        'Training availability in Indonesia' => array(
            'availability_badge' => array( 'Availability badge', 'text', null, 'Available in Indonesia' ),
            'delivery_format' => array( 'Delivery format', 'text' ),
            'delivery_location' => array( 'Training delivery location', 'text' ),
            'training_enquiries' => array( 'Training enquiries', 'textarea' ),
        ),
    );
}

function cu_certificate_flat_fields() {
    $fields = array();
    foreach ( cu_certificate_fields() as $group ) {
        $fields = array_merge( $fields, $group );
    }
    return $fields;
}

function cu_certificate_expired( $date ) {
    return (bool) ( $date && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) && $date < current_time( 'Y-m-d' ) );
}

function cu_certificate_date( $date ) {
    if ( ! $date ) {
        return '';
    }
    $parsed = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
    return $parsed && $parsed->format( 'Y-m-d' ) === $date ? wp_date( 'j F Y', $parsed->getTimestamp(), wp_timezone() ) : $date;
}

add_action(
    'add_meta_boxes',
    function () {
        add_meta_box(
            'certificate_details',
            'Certificate Details',
            function ( $post ) {
                wp_nonce_field( 'certificate_save_details', 'certificate_details_nonce' );
                foreach ( cu_certificate_fields() as $section => $fields ) {
                    echo '<h2>' . esc_html( $section ) . '</h2><table class="form-table"><tbody>';
                    foreach ( $fields as $key => $field ) {
                        $value = get_post_meta( $post->ID, '_' . $key, true );
                        if ( ! metadata_exists( 'post', $post->ID, '_' . $key ) && isset( $field[3] ) ) {
                            $value = $field[3];
                        }
                        echo '<tr><th><label for="' . esc_attr( $key ) . '">' . esc_html( $field[0] ) . '</label></th><td>';
                        if ( in_array( $field[1], array( 'textarea', 'list' ), true ) ) {
                            echo '<textarea class="large-text" rows="4" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '">' . esc_textarea( $value ) . '</textarea>';
                            if ( 'list' === $field[1] ) {
                                echo '<p class="description">One item per line.</p>';
                            }
                        } else {
                            $required = in_array( $key, array( 'certificate_number', 'training_title', 'issuance_date', 'expiry_date' ), true ) ? ' required' : '';
                            echo '<input class="regular-text" type="' . esc_attr( $field[1] ) . '" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '"' . $required . ' />';
                        }
                        echo '</td></tr>';
                        if ( 'expiry_date' === $key ) {
                            echo '<tr><th>Certificate status</th><td><input class="regular-text" id="cu-certificate-status" value="' . esc_attr( cu_certificate_expired( $value ) ? 'Expired' : 'Valid' ) . '" readonly aria-label="Certificate status" /></td></tr>';
                        }
                    }
                    echo '</tbody></table>';
                }
                echo '<script>(function(){var d=document.getElementById("expiry_date"),s=document.getElementById("cu-certificate-status"); if(d&&s){d.addEventListener("change",function(){var today=new Date(),local=[today.getFullYear(),String(today.getMonth()+1).padStart(2,"0"),String(today.getDate()).padStart(2,"0")].join("-");s.value=d.value&&d.value<local?"Expired":"Valid";});}})();</script>';
            },
            'certificate',
            'normal',
            'high'
        );
    }
);

add_action(
    'save_post_certificate',
    function ( $post_id ) {
        if ( ! isset( $_POST['certificate_details_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['certificate_details_nonce'] ) ), 'certificate_save_details' ) ) {
            return;
        }
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        $certificate_number = isset( $_POST['certificate_number'] ) ? sanitize_text_field( wp_unslash( $_POST['certificate_number'] ) ) : '';
        if ( $certificate_number !== '' ) {
            $duplicate = get_posts(
                array(
                    'post_type'      => 'certificate',
                    'post_status'    => 'any',
                    'posts_per_page' => 1,
                    'post__not_in'   => array( $post_id ),
                    'fields'         => 'ids',
                    'meta_query'     => array(
                        array(
                            'key'     => '_certificate_number',
                            'value'   => $certificate_number,
                            'compare' => '=',
                        ),
                    ),
                )
            );
            if ( ! empty( $duplicate ) ) {
                $certificate_number = '';
                set_transient( 'certificate_duplicate_' . get_current_user_id(), true, 60 );
            }
        }

        $values = array(
            'certificate_number' => $certificate_number,
            'training_title'     => isset( $_POST['training_title'] ) ? sanitize_text_field( wp_unslash( $_POST['training_title'] ) ) : '',
            'issuance_date'      => isset( $_POST['issuance_date'] ) ? sanitize_text_field( wp_unslash( $_POST['issuance_date'] ) ) : '',
            'expiry_date'        => isset( $_POST['expiry_date'] ) ? sanitize_text_field( wp_unslash( $_POST['expiry_date'] ) ) : '',
        );
        foreach ( cu_certificate_flat_fields() as $key => $field ) {
            if ( ! array_key_exists( $key, $values ) && isset( $_POST[ $key ] ) ) {
                $raw = wp_unslash( $_POST[ $key ] );
                $values[ $key ] = in_array( $field[1], array( 'textarea', 'list' ), true ) ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
            }
        }
        foreach ( $values as $key => $value ) {
            update_post_meta( $post_id, '_' . $key, $value );
        }
        if ( $certificate_number !== '' && get_the_title( $post_id ) !== $certificate_number ) {
            wp_update_post( array( 'ID' => $post_id, 'post_title' => $certificate_number ) );
        }
    }
);

add_action(
    'admin_notices',
    function () {
        $user_id = get_current_user_id();
        if ( get_transient( 'certificate_duplicate_' . $user_id ) ) {
            delete_transient( 'certificate_duplicate_' . $user_id );
            echo '<div class="notice notice-error is-dismissible"><p>Certificate Number tersebut sudah digunakan. Silakan gunakan nomor lain.</p></div>';
        }
    }
);

function cu_normalize_certificate_number( $raw_value ) {
    $value = trim( sanitize_text_field( wp_unslash( (string) $raw_value ) ) );
    if ( '' === $value || ! preg_match( '/^[A-Za-z0-9][A-Za-z0-9._\/ -]*$/', $value ) ) {
        return '';
    }
    return $value;
}

function cu_certificate_lookup_is_rate_limited() {
    $ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
    $key = 'certificate_lookup_rate_' . hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) );
    $count = (int) get_transient( $key );
    if ( $count >= 30 ) {
        return true;
    }
    set_transient( $key, $count + 1, 5 * MINUTE_IN_SECONDS );
    return false;
}

function cu_certificate_value( $id, $key ) {
    // Older records had a fixed issuer rather than a stored provider.
    if ( 'training_provider' === $key && ! metadata_exists( 'post', $id, '_training_provider' ) ) {
        return 'Control Union Academy';
    }
    return (string) get_post_meta( $id, '_' . $key, true );
}

function cu_certificate_grid_item( $label, $value, $class = '' ) {
    if ( '' === $value ) {
        return;
    }
    echo '<div class="cu-grid-item ' . esc_attr( $class ) . '"><div class="cu-label">' . esc_html( $label ) . '</div><div class="cu-value">' . nl2br( esc_html( $value ) ) . '</div></div>';
}

function cu_certificate_render_result( $id ) {
    $expiry = cu_certificate_value( $id, 'expiry_date' );
    $expired = cu_certificate_expired( $expiry );
    $status = $expired ? 'Expired' : 'Valid';
    $state = $expired ? 'expired' : 'valid';
    echo '<div class="cu-result-area"><a class="cu-another" href="' . esc_url( remove_query_arg( 'certificate_number' ) ) . '">&larr; Verify another certificate</a>';
    echo '<div class="cu-status-banner cu-' . esc_attr( $state ) . '"><span class="cu-status-icon" aria-hidden="true">';
    echo $expired ? '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>' : '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m7 12 3 3 7-7"/></svg>';
    echo '</span><div><strong>' . esc_html( strtoupper( $status ) ) . '</strong><p>' . esc_html( $expired ? 'This certificate expired on ' . cu_certificate_date( $expiry ) . ' and is no longer valid.' : 'This certificate is registered and currently valid.' ) . '</p></div></div>';
    echo '<section class="cu-card"><h2>Certificate details</h2>';
    $holder = cu_certificate_value( $id, 'certificate_holder' );
    if ( '' !== $holder ) {
        echo '<div class="cu-holder"><div class="cu-label">Certificate holder</div><div>' . esc_html( $holder ) . '</div></div>';
    }
    echo '<div class="cu-grid">';
    foreach ( array( 'certificate_number' => 'Certificate ID', 'training_title' => 'Training programme', 'completion_date' => 'Training completion date', 'issuance_date' => 'Certificate issue date', 'expiry_date' => 'Certificate expiry date' ) as $key => $label ) {
        $value = cu_certificate_value( $id, $key );
        cu_certificate_grid_item( $label, in_array( $key, array( 'completion_date', 'issuance_date', 'expiry_date' ), true ) ? cu_certificate_date( $value ) : $value );
    }
    echo '<div class="cu-grid-item"><div class="cu-label">Certificate status</div><div><span class="cu-pill cu-' . esc_attr( $state ) . '">' . esc_html( $status ) . '</span></div></div>';
    cu_certificate_grid_item( 'Training provider', cu_certificate_value( $id, 'training_provider' ) );
    cu_certificate_grid_item( 'Training location', cu_certificate_value( $id, 'training_location' ) );
    echo '</div></section>';
    $groups = cu_certificate_fields();
    foreach ( array( 'Training programme profile', 'Competency and assessment', 'Recertification' ) as $section ) {
        $content = '';
        ob_start();
        foreach ( $groups[ $section ] as $key => $field ) {
            $value = cu_certificate_value( $id, $key );
            if ( '' === trim( $value ) ) {
                continue;
            }
            if ( ! in_array( $key, array( 'programme_profile', 'recertification_intro' ), true ) ) {
                echo '<h3>' . esc_html( $field[0] ) . '</h3>';
            }
            if ( 'list' === $field[1] ) {
                echo '<ul>';
                foreach ( preg_split( '/\R/u', $value ) as $line ) {
                    if ( '' !== trim( $line ) ) {
                        echo '<li>' . esc_html( trim( $line ) ) . '</li>';
                    }
                }
                echo '</ul>';
            } else {
                echo '<p>' . nl2br( esc_html( $value ) ) . '</p>';
            }
        }
        $content = ob_get_clean();
        if ( '' !== $content ) {
            echo '<section class="cu-card"><h2>' . esc_html( $section ) . '</h2>' . $content . '</section>';
        }
    }
    $badge = cu_certificate_value( $id, 'availability_badge' );
    $format = cu_certificate_value( $id, 'delivery_format' );
    $location = cu_certificate_value( $id, 'delivery_location' );
    $enquiries = cu_certificate_value( $id, 'training_enquiries' );
    if ( $badge || $format || $location || $enquiries ) {
        echo '<section class="cu-card"><h2>Training availability in Indonesia</h2>';
        if ( $badge ) {
            echo '<p><span class="cu-pill cu-valid">' . esc_html( $badge ) . '</span></p>';
        }
        echo '<div class="cu-grid">';
        cu_certificate_grid_item( 'Delivery format', $format );
        cu_certificate_grid_item( 'Training delivery location', $location );
        cu_certificate_grid_item( 'Training enquiries', $enquiries, 'cu-grid-wide' );
        echo '</div></section>';
    }
    echo '<div class="cu-notice">This verification page provides confirmation of certificate registration within our organisation&#39;s official certificate registry. The information displayed reflects the certificate record available in our database at the time of verification.</div></div>';
}

add_shortcode(
    'certificate_lookup',
    function () {
        $raw_certificate_number = isset( $_GET['certificate_number'] ) ? (string) wp_unslash( $_GET['certificate_number'] ) : '';
        $certificate_number     = cu_normalize_certificate_number( $raw_certificate_number );
        $lookup_invalid         = '' !== trim( $raw_certificate_number ) && '' === $certificate_number;
        $lookup_rate_limited    = '' !== $certificate_number && cu_certificate_lookup_is_rate_limited();
        if ( $lookup_rate_limited ) {
            $certificate_number = '';
        }
        ob_start();
        echo '<style>
        .cu-verify-page{width:calc(100% - 32px);max-width:885px;margin:0 auto;color:#fff;font-family:Arial,sans-serif}.cu-header{display:flex;justify-content:space-between;align-items:center;padding:8px 16px;border-bottom:2px solid #1a1b3f;background:#fff;color:#20213d}.cu-logo{display:block;width:240px;height:auto;max-height:54px;object-fit:contain}.cu-registry{font-size:14px}.cu-panel{margin:16px 0;padding:24px 20px 26px;border-radius:14px;background:#1b1c45}.cu-panel h1{margin:0 0 8px;color:#fff;font-size:31px;line-height:1.2}.cu-panel .cu-intro{margin:0 0 18px;color:#91d6f5;font-size:16px;line-height:1.45}.cu-lookup-form{display:flex;flex-direction:column;gap:10px}.cu-lookup-form label{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0)}.cu-lookup-form input{box-sizing:border-box;width:100%;padding:12px 16px;border:0;border-radius:9px;background:#fff;color:#20213d;font-size:16px}.cu-lookup-form button{width:100%;padding:12px 16px;border:0;border-radius:9px;background:#39aee5;color:#fff;font-size:18px;font-weight:700;cursor:pointer}.cu-lookup-form button:hover{background:#238fc5}.cu-result,.cu-error{margin-top:16px;padding:18px;border-radius:9px;background:#fff;color:#20213d}.cu-result h2{margin-top:0;color:#1b1c45}.cu-result p{font-size:15px}.cu-another{display:block;margin:14px 0 0;color:#91d6f5;font-size:15px;text-decoration:none}.cu-another:hover{color:#fff;text-decoration:underline}.cu-error{color:#9b1c1c}@media(max-width:700px){.cu-verify-page{width:calc(100% - 24px)}.cu-header{padding:8px 10px;gap:8px}.cu-logo{width:165px;max-height:38px}.cu-registry{font-size:11px;text-align:right}.cu-panel{margin:12px 0;padding:20px 14px 22px}.cu-panel h1{font-size:27px}.cu-panel .cu-intro{font-size:15px}.cu-lookup-form input{font-size:16px}.cu-lookup-form button{font-size:17px}}
        .cu-result-area{background:#f0f0f0;color:#192039;padding:24px;margin:0 -24px 24px;line-height:1.55}.cu-result-area *{box-sizing:border-box}.cu-result-area .cu-another{margin:0 0 20px;color:#1685b9;text-decoration:underline;font-size:16px}.cu-result-area .cu-another:hover{color:#07577e}.cu-status-banner{display:flex;gap:18px;align-items:center;padding:24px;border-radius:12px;color:#fff;margin-bottom:18px}.cu-status-banner.cu-expired,.cu-pill.cu-expired{background:#d87309}.cu-status-banner.cu-valid,.cu-pill.cu-valid{background:#187d3b}.cu-status-icon{flex:0 0 52px;width:52px;height:52px;border-radius:50%;background:rgba(255,255,255,.22);display:grid;place-items:center}.cu-status-icon svg{width:30px;height:30px;fill:none;stroke:currentColor;stroke-width:2.5;stroke-linecap:round;stroke-linejoin:round}.cu-status-banner strong{display:block;color:#fff;font-size:36px;line-height:1.1}.cu-status-banner p{color:#fff;margin:5px 0 0;font-size:17px}.cu-card{background:#fff;border:1px solid #dedede;border-radius:12px;padding:24px;margin:0 0 18px;overflow-wrap:anywhere}.cu-card h2{font-size:21px;line-height:1.3;color:#1b203d;margin:0 0 18px;padding:0 0 14px;border-bottom:2px solid #9ed6e5}.cu-card h3{font-size:17px;line-height:1.4;color:#1b203d;margin:20px 0 7px;font-weight:700}.cu-card p,.cu-card ul{font-size:16px;line-height:1.55;margin:0 0 10px;color:#192039}.cu-card ul{padding-left:22px}.cu-card li{margin:3px 0}.cu-label{font-size:14px;color:#5e6675;font-weight:400;margin-bottom:4px}.cu-holder{border-bottom:1px solid #ddd;padding:4px 0 16px;font-weight:700;font-size:24px}.cu-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));column-gap:30px}.cu-grid-item{padding:14px 0;border-bottom:1px solid #ddd;min-width:0}.cu-value{font-size:17px;line-height:1.45}.cu-grid-wide{grid-column:1/-1}.cu-pill{display:inline-block;border-radius:999px;color:#fff;padding:4px 13px;font-size:14px;font-weight:700}.cu-notice{background:#fff;border-left:4px solid #39aee5;border-radius:6px;padding:18px;color:#5e6675;font-size:14px}.cu-error{margin:16px 0;color:#9b1c1c}.cu-lookup-form button:focus-visible,.cu-another:focus-visible{outline:3px solid #1685b9;outline-offset:3px}@media(max-width:700px){.cu-result-area{margin:0 -12px 12px;padding:18px 12px}.cu-card{padding:18px}.cu-status-banner{padding:18px;gap:12px}.cu-status-banner strong{font-size:28px}.cu-grid{grid-template-columns:1fr}.cu-grid-wide{grid-column:auto}.cu-holder{font-size:21px}}
        </style>';
        echo '<div class="cu-verify-page"><header class="cu-header"><img class="cu-logo" src="https://storage.googleapis.com/hostinger-agents-public-assets-prod/assets/0365d360-9bf2-40b8-a033-176b7d45d48f.png" alt="Control Union" /><div class="cu-registry">Digital Certificate Registry</div></header><section class="cu-panel">';
        echo '<h1>Verify Your Training Certificate</h1>';
        echo '<p class="cu-intro">Verify the authenticity, validity, and competency information of your training certificate through our official digital certificate registry.</p>';
        echo '<form method="get" class="cu-lookup-form">';
        echo '<label for="certificate_number">Enter Certificate ID</label>';
        echo '<input type="text" id="certificate_number" name="certificate_number" placeholder="Enter Certificate ID" value="' . esc_attr( $certificate_number ) . '" required />';
        echo '<button type="submit">Verify Certificate</button>';
        echo '</form></section>';
        if ( $lookup_invalid ) {
            echo '<p class="cu-error">Format Certificate Number tidak valid.</p>';
        } elseif ( $lookup_rate_limited ) {
            echo '<p class="cu-error">Terlalu banyak pencarian. Silakan coba lagi nanti.</p>';
        }

        if ( $certificate_number !== '' ) {
            $results = get_posts(
                array(
                    'post_type'      => 'certificate',
                    'post_status'    => 'publish',
                    'posts_per_page' => 1,
                    'meta_query'     => array(
                        array(
                            'key'     => '_certificate_number',
                            'value'   => $certificate_number,
                            'compare' => '=',
                        ),
                    ),
                )
            );
            if ( empty( $results ) ) {
                echo '<p class="cu-error">Certificate Number tidak ditemukan. Silakan periksa kembali nomor yang dimasukkan.</p>';
            } else {
                cu_certificate_render_result( $results[0]->ID );
            }
        }
        echo '</div>';
        return ob_get_clean();
    }
);

add_action(
    'admin_menu',
    function () {
        add_submenu_page(
            'edit.php?post_type=certificate',
            'Import/Export Certificate',
            'Import/Export',
            'manage_options',
            'certificate-import-export',
            function () {
                echo '<div class="wrap"><h1>Import/Export Certificate</h1>';
                echo '<h2>Export</h2><p>Download seluruh data certificate dalam format CSV yang dapat dibuka di Microsoft Excel.</p>';
                echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
                echo '<input type="hidden" name="action" value="certificate_export" />';
                wp_nonce_field( 'certificate_export' );
                submit_button( 'Export Certificate ke Excel', 'secondary' );
                echo '</form>';
                echo '<hr /><h2>Import</h2><p>Gunakan file CSV dengan urutan kolom: Certificate Number, Training Title, Certificate Issuance Date, Certificate Expiry Date.</p>';
                echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" enctype="multipart/form-data">';
                echo '<input type="hidden" name="action" value="certificate_import" />';
                wp_nonce_field( 'certificate_import' );
                echo '<input type="file" name="certificate_csv" accept=".csv,text/csv" required />';
                submit_button( 'Import Certificate', 'primary', 'submit', false );
                echo '</form></div>';
            }
        );
    }
);

add_action(
    'admin_post_certificate_export',
    function () {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Anda tidak memiliki izin untuk mengekspor data.' );
        }
        check_admin_referer( 'certificate_export' );
        $items = get_posts(
            array(
                'post_type'      => 'certificate',
                'post_status'    => 'any',
                'posts_per_page' => -1,
                'orderby'        => 'date',
                'order'          => 'DESC',
            )
        );
        nocache_headers();
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="certificates-' . gmdate( 'Y-m-d' ) . '.csv"' );
        echo "\xEF\xBB\xBF";
        $output = fopen( 'php://output', 'w' );
        $fields = cu_certificate_flat_fields();
        $old_keys = array( 'certificate_number', 'training_title', 'issuance_date', 'expiry_date' );
        $extra_fields = array_diff_key( $fields, array_flip( $old_keys ) );
        $headers = array( 'Certificate Number', 'Training Title', 'Certificate Issuance Date', 'Certificate Expiry Date', 'Issued by', 'Status' );
        foreach ( $extra_fields as $field ) {
            $headers[] = $field[0];
        }
        fputcsv( $output, $headers );
        foreach ( $items as $item ) {
            $row = array();
            foreach ( $old_keys as $key ) {
                $row[] = get_post_meta( $item->ID, '_' . $key, true );
            }
            $row[] = 'Control Union Academy';
            $row[] = get_post_status( $item->ID );
            foreach ( $extra_fields as $key => $field ) {
                $row[] = cu_certificate_value( $item->ID, $key );
            }
            fputcsv( $output, $row );
        }
        fclose( $output );
        exit;
    }
);

add_action(
    'admin_post_certificate_import',
    function () {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Anda tidak memiliki izin untuk mengimpor data.' );
        }
        check_admin_referer( 'certificate_import' );
        $user_id = get_current_user_id();
        $created = 0;
        $skipped = 0;
        if ( empty( $_FILES['certificate_csv']['tmp_name'] ) || UPLOAD_ERR_OK !== $_FILES['certificate_csv']['error'] ) {
            set_transient( 'certificate_import_result_' . $user_id, 'File CSV tidak dapat dibaca.', 60 );
            wp_safe_redirect( admin_url( 'edit.php?post_type=certificate&page=certificate-import-export' ) );
            exit;
        }
        $handle = fopen( $_FILES['certificate_csv']['tmp_name'], 'r' );
        if ( false === $handle ) {
            set_transient( 'certificate_import_result_' . $user_id, 'File CSV tidak dapat dibuka.', 60 );
            wp_safe_redirect( admin_url( 'edit.php?post_type=certificate&page=certificate-import-export' ) );
            exit;
        }
        $headers = fgetcsv( $handle );
        $header_map = array();
        if ( is_array( $headers ) ) {
            foreach ( $headers as $index => $header ) {
                $header_map[ trim( preg_replace( '/^\xEF\xBB\xBF/', '', (string) $header ) ) ] = $index;
            }
        }
        $extra_fields = array_diff_key( cu_certificate_flat_fields(), array_flip( array( 'certificate_number', 'training_title', 'issuance_date', 'expiry_date' ) ) );
        while ( false !== ( $row = fgetcsv( $handle ) ) ) {
            if ( count( $row ) < 4 ) {
                $skipped++;
                continue;
            }
            $number = sanitize_text_field( $row[0] );
            if ( '' === $number ) {
                $skipped++;
                continue;
            }
            $duplicate = get_posts( array(
                'post_type'      => 'certificate',
                'post_status'    => 'any',
                'posts_per_page' => 1,
                'fields'         => 'ids',
                'meta_query'     => array( array( 'key' => '_certificate_number', 'value' => $number, 'compare' => '=' ) ),
            ) );
            if ( ! empty( $duplicate ) ) {
                $skipped++;
                continue;
            }
            $post_id = wp_insert_post( array( 'post_type' => 'certificate', 'post_status' => 'publish', 'post_title' => $number ), true );
            if ( is_wp_error( $post_id ) ) {
                $skipped++;
                continue;
            }
            update_post_meta( $post_id, '_certificate_number', $number );
            update_post_meta( $post_id, '_training_title', sanitize_text_field( $row[1] ) );
            update_post_meta( $post_id, '_issuance_date', sanitize_text_field( $row[2] ) );
            update_post_meta( $post_id, '_expiry_date', sanitize_text_field( $row[3] ) );
            foreach ( $extra_fields as $key => $field ) {
                if ( isset( $header_map[ $field[0] ] ) && isset( $row[ $header_map[ $field[0] ] ] ) ) {
                    $value = $row[ $header_map[ $field[0] ] ];
                    $value = in_array( $field[1], array( 'textarea', 'list' ), true ) ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
                    update_post_meta( $post_id, '_' . $key, $value );
                }
            }
            $created++;
        }
        fclose( $handle );
        set_transient( 'certificate_import_result_' . $user_id, 'Import selesai: ' . $created . ' data ditambahkan, ' . $skipped . ' data dilewati karena duplikat atau format tidak lengkap.', 60 );
        wp_safe_redirect( admin_url( 'edit.php?post_type=certificate&page=certificate-import-export' ) );
        exit;
    }
);

add_action(
    'admin_notices',
    function () {
        $key = 'certificate_import_result_' . get_current_user_id();
        $message = get_transient( $key );
        if ( $message ) {
            delete_transient( $key );
            echo '<div class="notice notice-info is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
        }
    }
);
