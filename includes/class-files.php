<?php
/**
 * Files related functions
 *
 * This class defines all code necessary to upload files.
 *
 * @since      1.0.0
 * @author     GeoDirectory Team <info@wpgeodirectory.com>
 */
class UsersWP_Files {

	/**
	 * Handles file upload request.
	 *
	 * @since       1.0.0
	 * @package     userswp
	 * @param       object          $field      Field info object.
	 * @param       array           $files      $_FILES array.
	 * @return      bool|array                  Uploaded file url info array.
	 */
	public function handle_file_upload( $field, $files ) {
		if ( isset( $files[ $field->htmlvar_name ] ) && ! empty( $files[ $field->htmlvar_name ] ) && ! empty( $files[ $field->htmlvar_name ]['name'] ) ) {
			$extra_fields = maybe_unserialize( $field->extra_fields );

			$allowed_mime_types = array();
			if ( isset( $extra_fields['uwp_file_types'] ) && ! in_array( "*", $extra_fields['uwp_file_types'] ) ) {
				$allowed_mime_types = $extra_fields['uwp_file_types'];
			}

			$allowed_mime_types = apply_filters( 'uwp_fields_allowed_mime_types', $allowed_mime_types, $field->htmlvar_name );

			$file_urls       = array();
			$files_to_upload = $this->prepare_files( $files[ $field->htmlvar_name ] );
			$max_upload_size = $this->uwp_get_max_upload_size( $field->form_type, $field->htmlvar_name );

			if ( ! $max_upload_size ) {
				$max_upload_size = 0;
			}

			// Mime types this field accepts: the field's own extensions, limited to what WordPress allows the current visitor.
			$field_mimes = $this->get_field_upload_mimes( $allowed_mime_types );

			if ( ! empty( $allowed_mime_types ) && empty( $field_mimes ) ) {
				return new WP_Error( 'validation-error', __( 'This file field does not accept any file types that can be uploaded.', 'userswp' ) );
			}

			foreach ( $files_to_upload as $file_key => $file_to_upload ) {
				$file_name = isset( $file_to_upload['name'] ) ? esc_html( (string) $file_to_upload['name'] ) : __( 'Upload File', 'userswp' );

				if ( ( isset( $file_to_upload['error'] ) && UPLOAD_ERR_OK !== (int) $file_to_upload['error'] ) || empty( $file_to_upload['tmp_name'] ) || ! is_uploaded_file( $file_to_upload['tmp_name'] ) || ! is_readable( $file_to_upload['tmp_name'] ) ) {
					return new WP_Error( 'validation-error', wp_sprintf( __( '%s - The file could not be uploaded. Please try again.', 'userswp' ), $file_name ) );
				}

				if ( ! empty( $allowed_mime_types ) ) {
					$type_error = wp_sprintf( __( '%1$s - Allowed files types are: %2$s', 'userswp' ), $file_name, implode( ', ', array_map( 'sanitize_text_field', (array) $allowed_mime_types ) ) );
				} else {
					$type_error = wp_sprintf( __( '%s - Sorry, this file type is not permitted for security reasons.', 'userswp' ), $file_name );
				}

				/*
				 * Never trust the browser supplied $_FILES['type']. Work out the type from the file name and
				 * the file contents and check it against the extensions allowed for this field.
				 */
				$checked = wp_check_filetype_and_ext( $file_to_upload['tmp_name'], $file_to_upload['name'], $field_mimes );

				if ( empty( $checked['ext'] ) || empty( $checked['type'] ) ) {
					return new WP_Error( 'validation-error', $type_error );
				}

				$checked_ext = strtolower( $checked['ext'] );

				if ( ! empty( $allowed_mime_types ) && ! in_array( $checked_ext, array_map( 'strtolower', (array) $allowed_mime_types ), true ) ) {
					return new WP_Error( 'validation-error', $type_error );
				} elseif ( in_array( $field->htmlvar_name, array( 'banner', 'avatar' ) ) && ! wp_match_mime_types( 'image', $checked['type'] ) ) {
					return new WP_Error( 'validation-error', wp_sprintf( __( '%s - The uploaded file is not a valid image. Please try again.', 'userswp' ), $file_name ) );
				}

				// Reject files that a browser could sniff and render as an HTML document (e.g. HTML disguised as media).
				if ( $this->file_has_html_content( $file_to_upload['tmp_name'], $checked['type'] ) ) {
					return new WP_Error( 'validation-error', wp_sprintf( __( '%s - Sorry, this file type is not permitted for security reasons.', 'userswp' ), $file_name ) );
				}

				// Use the server side detected values from here on.
				$file_to_upload['type'] = $checked['type'];
				if ( ! empty( $checked['proper_filename'] ) ) {
					$file_to_upload['name'] = $checked['proper_filename'];
				}

				if ( $file_to_upload['size'] > $max_upload_size ) {
					return new WP_Error( 'file-too-big', wp_sprintf( __( '%1$s - The uploaded file is too big. Maximum size allowed: %2$s', 'userswp' ), $file_name, $this->uwp_formatSizeUnits( $max_upload_size ) ) );
				}

				$error_result = apply_filters( 'uwp_handle_file_upload_error_checks', true, $field, $file_key, $file_to_upload );
				if ( is_wp_error( $error_result ) ) {
					return $error_result;
				}

				remove_filter( 'wp_handle_upload_prefilter', array( $this, 'wp_media_restrict_file_types' ) );

				if ( in_array( $field->htmlvar_name, array( 'avatar', 'banner' ) ) ) {
					add_filter( 'upload_dir', 'uwp_handle_multisite_profile_image', 10, 1 );
				}

				$uploaded_file = $this->upload_file(
					$file_to_upload,
					array(
						'file_key'           => $file_key,
						'allowed_mime_types' => $field_mimes,
					)
				);

				add_filter( 'wp_handle_upload_prefilter', array( $this, 'wp_media_restrict_file_types' ) );

				if ( is_wp_error( $uploaded_file ) ) {
					return new WP_Error( 'validation-error', $uploaded_file->get_error_message() );
				} else {
					// Record this upload so the crop handler only accepts the user's own file.
					if ( in_array( $field->htmlvar_name, array( 'avatar', 'banner' ), true ) && get_current_user_id() ) {
						update_user_meta( get_current_user_id(), '_uwp_pending_' . $field->htmlvar_name . '_upload', $uploaded_file->url );
					}

					$file_urls[] = array(
						'url'  => $uploaded_file->url,
						'path' => $uploaded_file->path,
						'size' => $uploaded_file->size,
						'name' => $uploaded_file->name,
						'type' => $uploaded_file->type
					);
				}
			}

			return current( $file_urls );
		}

		return true;
	}

	/**
	 * Formats the file size into human readable form.
	 *
	 * @since       1.0.0
	 * @package     userswp
	 * @param       int         $bytes      Size in Bytes.
	 * @return      string                  Size in human readable form.
	 */
	public function uwp_formatSizeUnits( $bytes ) {
		if ( $bytes >= 1073741824 ) {
			$bytes = number_format( $bytes / 1073741824, 2 ) . ' GB';
		} elseif ( $bytes >= 1048576 ) {
			$bytes = number_format( $bytes / 1048576, 2 ) . ' MB';
		} elseif ( $bytes >= 1024 ) {
			$bytes = number_format( $bytes / 1024, 2 ) . ' kB';
		} elseif ( $bytes > 1 ) {
			$bytes = $bytes . ' bytes';
		} elseif ( $bytes == 1 ) {
			$bytes = $bytes . ' byte';
		} else {
			$bytes = '0 bytes';
		}

		return $bytes;
	}

	/**
	 * Formats the file size in KB.
	 *
	 * @since       1.0.0
	 * @package     userswp
	 * @param       int         $bytes      Size in Bytes.
	 * @return      int                     Size in KB.
	 */
	public function uwp_formatSizeinKb( $bytes ) {
		$kb = $bytes / 1024;
		return $kb;
	}

	/**
	 * Gets the size is bytes for given value.
	 *
	 * @since       1.0.0
	 * @package     userswp
	 * @param       string      $val    Size in human readable form.
	 * @return      int                 Value in bytes.
	 */
	public function uwp_get_size_in_bytes( $val ) {
		$val  = trim( $val );
		$last = strtolower( $val[ strlen( $val ) - 1 ] );
		$val  = substr( $val, 0, -1 );

		switch ( $last ) {
			// The 'G' modifier is available since PHP 5.1.0
			case 'g':
				$val *= ( 1024 * 1024 * 1024 ); // 1073741824
				break;
			case 'm':
				$val *= ( 1024 * 1024 ); // 1048576
				break;
			case 'k':
				$val *= 1024;
				break;
		}

		return $val;
	}

	/**
	 * Processes the file upload.
	 *
	 * @since       1.0.0
	 * @package     userswp
	 * @param       array       $file       File info to upload.
	 * @param       array       $args       File upload helper args.
	 * @return      object                  Uploaded file info
	 */
	public function upload_file( $file, $args = array() ) {
		include_once ABSPATH . 'wp-admin/includes/file.php';
		include_once ABSPATH . 'wp-admin/includes/media.php';
		include_once ABSPATH . 'wp-admin/includes/image.php';

		$args = wp_parse_args(
			$args,
			array(
				'file_key'           => '',
				'file_label'         => '',
				'allowed_mime_types' => get_allowed_mime_types()
			)
		);

		$uploaded_file = new stdClass();

		// Determine the real type from the file name and contents, never from the browser supplied type.
		$checked = ! empty( $file['tmp_name'] ) && ! empty( $file['name'] ) ? wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], $args['allowed_mime_types'] ) : array(
			'ext'             => false,
			'type'            => false,
			'proper_filename' => false
		);

		if ( ! empty( $checked['type'] ) ) {
			$file['type'] = $checked['type'];
			if ( ! empty( $checked['proper_filename'] ) ) {
				$file['name'] = $checked['proper_filename'];
			}
		} else {
			$file['type'] = '';
		}

		if ( empty( $checked['ext'] ) || empty( $file['type'] ) || ! in_array( $file['type'], $args['allowed_mime_types'], true ) ) {
			if ( $args['file_label'] ) {
				return new WP_Error( 'upload', sprintf( __( '"%s" (filetype %s) needs to be one of the following file types: %s', 'userswp' ), $args['file_label'], $file['type'], implode( ', ', array_keys( $args['allowed_mime_types'] ) ) ) );
			} else {
				return new WP_Error( 'upload', sprintf( __( 'Uploaded files need to be one of the following file types: %s', 'userswp' ), implode( ', ', array_keys( $args['allowed_mime_types'] ) ) ) );
			}
		} else {
			$overrides = apply_filters( 'uwp_handle_upload_overrides', array( 'test_form' => false ) );
			$overrides = is_array( $overrides ) ? $overrides : array();

			// Always let WordPress verify the file type against the same restricted list.
			$overrides['mimes'] = $args['allowed_mime_types'];
			unset( $overrides['test_type'] );

			$upload = wp_handle_upload( $file, $overrides );

			if ( ! empty( $upload['error'] ) ) {
				return new WP_Error( 'upload', $upload['error'] );
			} else {
				if ( ! empty( $upload['type'] ) && $upload['type'] != 'image/png' && strpos( $upload['type'], 'image/' ) === 0 ) {
					// Fetch additional metadata from EXIF/IPTC.
					$exif_meta = wp_read_image_metadata( $upload['file'] );

					if ( ! empty( $exif_meta ) && is_array( $exif_meta ) && ! empty( $exif_meta['orientation'] ) && 1 !== (int) $exif_meta['orientation'] ) {
						$editor = wp_get_image_editor( $upload['file'] );

						if ( ! empty( $editor ) && ! is_wp_error( $editor ) ) {
							// Rotate the whole original image if there is EXIF data and "orientation" is not 1.
							$rotated = $editor->maybe_exif_rotate();
							$rotated = $rotated === true ? $editor->save( $editor->generate_filename( 'rotated' ) ) : false;

							if ( ! empty( $rotated ) && ! is_wp_error( $rotated ) && ! empty( $rotated['path'] ) ) {
								$upload['url']  = str_replace( basename( $upload['url'] ), basename( $rotated['path'] ), $upload['url'] );
								$upload['file'] = $rotated['path'];
							}
						}
					}
				}

				$uploaded_file->url       = $upload['url'];
				$uploaded_file->name      = basename( $upload['file'] );
				$uploaded_file->path      = $upload['file'];
				$uploaded_file->type      = $upload['type'];
				$uploaded_file->size      = $file['size'];
				$uploaded_file->extension = substr( strrchr( $uploaded_file->name, '.' ), 1 );
			}
		}

		return $uploaded_file;
	}

	/**
	 * Returns the mime types a file field accepts, in the format used by get_allowed_mime_types().
	 *
	 * The list is always limited to the types WordPress allows the current visitor to upload, so a field
	 * can never accept a type (such as .html or .js) that WordPress itself would refuse.
	 *
	 * @since       1.2.88
	 * @package     userswp
	 * @param       array       $allowed_exts   Extensions allowed for the field. Empty for all types.
	 * @return      array                       Extension regex => mime type.
	 */
	public function get_field_upload_mimes( $allowed_exts = array() ) {
		$wp_mimes = get_allowed_mime_types();

		// Never accept types that can be rendered as active content on the site's origin.
		$blocked_exts = apply_filters( 'uwp_blocked_upload_extensions', array( 'htm', 'html', 'shtml', 'xhtml', 'xht', 'xml', 'svg', 'svgz', 'js', 'mjs', 'swf', 'php', 'phtml', 'exe' ) );

		$allowed_exts = array_filter( array_map( 'strtolower', array_map( 'trim', (array) $allowed_exts ) ) );

		$mimes = array();
		foreach ( $wp_mimes as $ext_regex => $mime ) {
			$exts = array_diff( explode( '|', strtolower( $ext_regex ) ), $blocked_exts );

			if ( ! empty( $allowed_exts ) ) {
				$exts = array_intersect( $exts, $allowed_exts );
			}

			if ( ! empty( $exts ) ) {
				$mimes[ implode( '|', $exts ) ] = $mime;
			}
		}

		return apply_filters( 'uwp_field_upload_mimes', $mimes, $allowed_exts );
	}

	/**
	 * Checks whether an uploaded file starts with content a browser may sniff and render as HTML.
	 *
	 * @since       1.2.88
	 * @package     userswp
	 * @param       string      $path       Path to the uploaded (temporary) file.
	 * @param       string      $mime_type  Detected mime type.
	 * @return      bool                    True if the file looks like HTML/script content.
	 */
	public function file_has_html_content( $path, $mime_type = '' ) {
		if ( empty( $path ) || ! is_readable( $path ) ) {
			return true;
		}

		$handle = @fopen( $path, 'rb' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $handle ) {
			return true;
		}

		$head = fread( $handle, 1024 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

		if ( false === $head ) {
			return true;
		}

		// Ignore NUL bytes (e.g. UTF-16) so they can't be used to hide markup.
		$head = str_replace( "\0", '', $head );

		// 1) Content that a browser's MIME sniffer treats as HTML/XML when it appears at the start of the file.
		$starts_with_markup = (bool) preg_match( '/^[\x09\x0A\x0C\x0D\x20]*<(?:!doctype\s+html|html|head|script|iframe|h1|div|font|table|a|style|title|b|body|br|p|!--|\?xml|svg)(?:[\s>\/]|$)/i', $head );

		// 2) High risk tags anywhere in the first bytes, e.g. HTML appended after a fake media/PDF header.
		$contains_markup = (bool) preg_match( '/<\s*(?:!doctype\s+html|html|head|body|script|iframe|frameset|object|embed|svg|meta|base|x:script)[\s>\/]/i', $head );

		$has_html = $starts_with_markup || $contains_markup;

		return (bool) apply_filters( 'uwp_file_has_html_content', $has_html, $path, $mime_type );
	}

	/**
	 * Prepares the files for upload
	 *
	 * @since       1.0.0
	 * @package     userswp
	 * @param       array       $file_data      Files to upload
	 * @return      array                       Prepared files.
	 */
	public function prepare_files( $file_data ) {
		$files_to_upload = array();

		if ( is_array( $file_data['name'] ) ) {
			foreach ( $file_data['name'] as $file_data_key => $file_data_value ) {
				if ( $file_data['name'][ $file_data_key ] ) {
					$files_to_upload[] = array(
						'name'     => $file_data['name'][ $file_data_key ],
						'type'     => $file_data['type'][ $file_data_key ],
						'tmp_name' => $file_data['tmp_name'][ $file_data_key ],
						'error'    => $file_data['error'][ $file_data_key ],
						'size'     => $file_data['size'][ $file_data_key ]
					);
				}
			}
		} else {
			$files_to_upload[] = $file_data;
		}

		return $files_to_upload;
	}

	/**
	 * Validates the file uploads.
	 *
	 * @since       1.0.0
	 * @package     userswp
	 * @param       array       $files          $_FILES array
	 * @param       string      $type           Form type.
	 * @param       bool        $url_only       Return only the url or whole file info?
	 * @param       array|bool  $fields         Form fields.
	 * @return      array                       Validated data.
	 */
	public function validate_uploads( $files, $type, $url_only = true, $fields = false ) {
		$validated_data = array();

		if ( empty( $files ) ) {
			return $validated_data;
		}

		if ( ! $fields ) {
			global $wpdb;
			$table_name = uwp_get_table_prefix() . 'uwp_form_fields';

			if ( $type == 'register' ) {
				$fields = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . $table_name . " WHERE form_type = %s AND field_type = 'file' AND is_active = '1' AND is_register_field = '1' ORDER BY sort_order ASC", array( 'account' ) ) );
			} elseif ( $type == 'account' ) {
				$fields = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . $table_name . " WHERE form_type = %s AND field_type = 'file' AND is_active = '1' AND is_register_only_field = '0' ORDER BY sort_order ASC", array( 'account' ) ) );
			} else {
				$fields = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . $table_name . " WHERE form_type = %s AND field_type = 'file' AND is_active = '1' ORDER BY sort_order ASC", array( $type ) ) );
			}
		}

		if ( ! empty( $fields ) ) {
			foreach ( $fields as $field ) {
				if ( isset( $files[ $field->htmlvar_name ] ) && ! empty( $files[ $field->htmlvar_name ]['name'] ) ) {
					$file_urls = $this->handle_file_upload( $field, $files );

					if ( is_wp_error( $file_urls ) ) {
						return $file_urls;
					}

					if ( $url_only ) {
						$validated_data[ $field->htmlvar_name ] = $file_urls['url'];
					} else {
						$validated_data[ $field->htmlvar_name ] = $file_urls;
					}
				}
			}
		}

		return $validated_data;
	}

	/**
	 * Displays the preview for images and links for other types above the field for existing uploads.
	 *
	 * @since       1.0.0
	 * @package     userswp
	 * @param       object      $field          Form field info.
	 * @param       string      $value          Value of the field.
	 * @param       bool        $removable      Is this value removable by user?
	 * @return      string                      HTML output.
	 */
	public function file_upload_preview( $field, $value, $removable = true ) {
		$output = '';

		$value = esc_html( $value );

		if ( $field->htmlvar_name == "banner" ) {
			$htmlvar = "banner_thumb";
		} elseif ( $field->htmlvar_name == "avatar" ) {
			$htmlvar = "avatar_thumb";
		} else {
			$htmlvar = $field->htmlvar_name;
		}

		// If is current user's profile (profile.php)
		if ( is_admin() && defined( 'IS_PROFILE_PAGE' ) && IS_PROFILE_PAGE ) {
			$user_id = get_current_user_id();
			// If is another user's profile page
		} elseif ( is_admin() && ! empty( $_GET['user_id'] ) && is_numeric( $_GET['user_id'] ) ) {
			$user_id = absint( $_GET['user_id'] );
			// Otherwise something is wrong.
		} else {
			$user_id = get_current_user_id();
		}

		if ( $value ) {
			$upload_dir = wp_upload_dir();
			if ( substr( $value, 0, 4 ) !== "http" ) {
				$value = $upload_dir['baseurl'] . $value;
			}

			$file        = basename( $value );
			$filetype    = wp_check_filetype( $file );
			$image_types = array( 'png', 'jpg', 'jpeg', 'gif' );

			if ( in_array( $filetype['ext'], $image_types ) ) {
				$output .= '<div class="uwp_file_preview_wrap mb-3">';
				$output .= '<a href="' . $value . '" class="uwp_upload_file_preview"><img style="max-width:100px;" src="' . $value . '" /></a>';
				if ( $removable ) {
					$output .= ' <a onclick="return confirm(\'Are you sure?\')" href="#" id="' . esc_attr( $htmlvar ) . '" data-htmlvar="' . esc_attr( $htmlvar ) . '" data-uid="' . esc_attr( $user_id ) . '" class="uwp_upload_file_remove align-bottom text-danger ms-3 ml-3"><i class="fas fa-trash-alt"></i> ' . esc_html__( 'Remove Image', 'userswp' ) . '</a>';
				}
				$output .= '</div>';
				?>
				<?php
			} else {
				if ( $filetype['ext'] == 'pdf' ) {
					$file_type_class = 'fa-file-pdf';
				} elseif ( $filetype['ext'] == 'zip' ||  $filetype['ext'] == 'tar' ) {
					$file_type_class = 'fa-file-archive';
				} elseif ( $filetype['ext'] == 'doc' ||  $filetype['ext'] == 'odt' ) {
					$file_type_class = 'fa-file-word';
				} elseif ( $filetype['ext'] == 'txt' ||  $filetype['ext'] == 'text' ) {
					$file_type_class = 'fa-file';
				} elseif ( $filetype['ext'] == 'csv' ||  $filetype['ext'] == 'ods' ||  $filetype['ext'] == 'ots' ) {
					$file_type_class = 'fa-file-excel';
				} elseif ( $filetype['ext'] == 'avi' ||  $filetype['ext'] == 'mp4' ||  $filetype['ext'] == 'mov' ) {
					$file_type_class = 'fa-file-video';
				} else {
					$file_type_class = 'fa-file';
				}

				$output .= '<div class="uwp_file_preview_wrap mb-2">';
				$output .= '<a href="' . $value . '" class="uwp_upload_file_preview text-primary" download rel="noopener noreferrer"><i class="fas ' . esc_attr( $file_type_class ) . '"></i> ' . esc_html( $file ) . '</a>';
				if ( $removable ) {
					$output .= ' <a onclick="return confirm(\'' . esc_js( __( 'Are you sure?', 'userswp' ) ) . '\')" href="#" id="' . esc_attr( $htmlvar ) . '" data-htmlvar="' . esc_attr( $htmlvar ) . '" data-uid="' . absint( $user_id ) . '" class="uwp_upload_file_remove text-danger ms-3 ml-3"><i class="fas fa-trash-alt"></i> ' . esc_html__( 'Remove File', 'userswp' ) . '</a>';
				}
				$output .= '</div>';
				?>
				<?php
			}
		}

		return $output;
	}

	/**
	 * restrict files to certain types
	 *
	 * @since       1.0.0
	 * @package     userswp
	 * @param       array       $file   File info.
	 * @return      array               Modified file info.
	 */
	public function wp_media_restrict_file_types( $file ) {
		// This bit is for the flash uploader
		if ( $file['type'] == 'application/octet-stream' && isset( $file['tmp_name'] ) ) {
			$file_size = getimagesize( $file['tmp_name'] );
			if ( isset( $file_size['error'] ) && $file_size['error'] != 0 ) {
				$file['error'] = "Unexpected Error: {$file_size['error']}";
				return $file;
			} else {
				$file['type'] = $file_size['mime'];
			}
		}

		list( $category, $type ) = explode( '/', $file['type'] );
		if ( 'image' != $category || ! in_array( $type, array( 'jpg', 'jpeg', 'gif', 'png' ) ) ) {
			$file['error'] = "Sorry, you can only upload a .GIF, a .JPG, or a .PNG image file.";
		} else if ( $post_id = ( isset( $_REQUEST['post_id'] ) ? absint( $_REQUEST['post_id'] ) : false ) ) {
			if ( count( get_posts( "post_type=attachment&post_parent={$post_id}" ) ) > 0 )
				$file['error'] = "Sorry, you cannot upload more than one (1) image.";
		}

		return $file;
	}

	/**
	 * Check whether the uploads is from the profile page.
	 *
	 * @since       1.0.0
	 * @package     userswp
	 * @return      bool
	 */
	public function doing_upload() {
		return isset( $_POST['uwp_profile_upload'] ) ? true : false;
	}

	/**
	 * Check whether the request is a genuine profile page upload by a logged in user.
	 *
	 * Unlike doing_upload() this verifies the nonce, so it must only be called once
	 * pluggable functions are available (not from the plugin constructor).
	 *
	 * @since       1.2.82
	 * @package     userswp
	 * @return      bool
	 */
	public function is_valid_profile_upload() {
		if ( ! $this->doing_upload() || ! is_user_logged_in() || empty( $_POST['uwp_profile_upload_nonce'] ) ) {
			return false;
		}

		return (bool) wp_verify_nonce( sanitize_key( wp_unslash( $_POST['uwp_profile_upload_nonce'] ) ), 'uwp_profile_upload' );
	}

	/**
	 * Gets the maximum file upload size.
	 *
	 * @since       1.0.0
	 * @package     userswp
	 * @param       string|bool        $form_type              Form type.
	 * @param       string|bool        $field_htmlvar_name     htmlvar_name key.
	 * @return      int                                         Allowed upload size.
	 */
	public function uwp_get_max_upload_size( $form_type = false, $field_htmlvar_name = false ) {
		if ( is_multisite() ) {
			$network_setting_size = esc_attr( get_option( 'fileupload_maxk', 300 ) );
			$max_upload_size      = $this->uwp_get_size_in_bytes( $network_setting_size . 'k' );
			if ( $max_upload_size > wp_max_upload_size() ) {
				$max_upload_size = wp_max_upload_size();
			}
		} else {
			$max_upload_size = wp_max_upload_size();
		}

		$max_upload_size = apply_filters( 'uwp_get_max_upload_size', $max_upload_size, $form_type, $field_htmlvar_name );

		return $max_upload_size;
	}

	/**
	 * Modifies the maximum file upload size based on the setting.
	 *
	 * @since       1.0.0
	 * @package     userswp
	 *
	 * @param       int         $bytes      Size in bytes.
	 * @param       string      $type       File upload type.
	 *
	 * @return      int                     Size in bytes.
	 */
	public function uwp_modify_get_max_upload_size( $bytes, $type ) {
		if ( $type == 'avatar' ) {
			$kb = uwp_get_option( 'profile_avatar_size', false );
			if ( $kb ) {
				$bytes = intval( $kb ) * 1024;
			}
		}

		if ( $type == 'banner' ) {
			$kb = uwp_get_option( 'profile_banner_size', false );
			if ( $kb ) {
				$bytes = intval( $kb ) * 1024;
			}
		}

		return $bytes;
	}

	/**
	 * Gets the file type using the extension.
	 * Ex: 'jpg'  => 'image/jpeg'
	 *
	 * @since       1.0.0
	 * @package     userswp
	 *
	 * @param       string      $ext        Extension string. Ex: png, jpg
	 *
	 * @return      string                  File type.
	 */
	public function get_file_type( $ext ) {
		$allowed_file_types = $this->allowed_mime_types();
		$file_types         = array();

		foreach ( $allowed_file_types as $format => $types ) {
			$file_types = array_merge( $file_types, $types );
		}

		$file_types = array_flip( $file_types );

		return isset( $file_types[ $ext ] ) ? $file_types[ $ext ] : '';
	}

	/**
	 * Returns allowed mime types in uploads
	 *
	 * @since       1.0.0
	 * @package     userswp
	 *
	 * @return      array       Allowed mime types.
	 */
	public function allowed_mime_types() {
		return apply_filters(
			'uwp_allowed_mime_types',
			array(
				'Image'       => array( // Image formats.
					'jpg'  => 'image/jpeg',
					'jpe'  => 'image/jpeg',
					'jpeg' => 'image/jpeg',
					'gif'  => 'image/gif',
					'png'  => 'image/png',
					'bmp'  => 'image/bmp',
					'ico'  => 'image/x-icon',
				),
				'Video'       => array( // Video formats.
					'asf'  => 'video/x-ms-asf',
					'avi'  => 'video/avi',
					'flv'  => 'video/x-flv',
					'mkv'  => 'video/x-matroska',
					'mp4'  => 'video/mp4',
					'mpeg' => 'video/mpeg',
					'mpg'  => 'video/mpeg',
					'wmv'  => 'video/x-ms-wmv',
					'3gp'  => 'video/3gpp',
				),
				'Audio'       => array( // Audio formats.
					'ogg' => 'audio/ogg',
					'mp3' => 'audio/mpeg',
					'wav' => 'audio/wav',
					'wma' => 'audio/x-ms-wma',
				),
				'Text'        => array( // Text formats.
					'css'  => 'text/css',
					'csv'  => 'text/csv',
					'htm'  => 'text/html',
					'html' => 'text/html',
					'txt'  => 'text/plain',
					'rtx'  => 'text/richtext',
					'vtt'  => 'text/vtt',
				),
				'Application' => array( // Application formats.
					'doc'  => 'application/msword',
					'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
					'exe'  => 'application/x-msdownload',
					'js'   => 'application/javascript',
					'odt'  => 'application/vnd.oasis.opendocument.text',
					'pdf'  => 'application/pdf',
					'pot'  => 'application/vnd.ms-powerpoint',
					'ppt'  => 'application/vnd.ms-powerpoint',
					'pptx' => 'application/vnd.ms-powerpoint',
					'psd'  => 'application/octet-stream',
					'rar'  => 'application/rar',
					'rtf'  => 'application/rtf',
					'swf'  => 'application/x-shockwave-flash',
					'tar'  => 'application/x-tar',
					'xls'  => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
					'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
					'zip'  => 'application/zip',
				)
			)
		);
	}

	/**
	 * Initiate the WordPress file system and provide fallback if needed.
	 *
	 * @since 1.2.2
	 * @package userswp
	 * @return bool|string Returns the file system class on success. False on failure.
	 */
	public static function uwp_init_filesystem() {
		if ( ! function_exists( 'get_filesystem_method' ) ) {
			require_once( ABSPATH . "/wp-admin/includes/file.php" );
		}

		$access_type = get_filesystem_method();

		if ( $access_type === 'direct' ) {
			/* you can safely run request_filesystem_credentials() without any issues and don't need to worry about passing in a URL */
			$creds = request_filesystem_credentials( trailingslashit( site_url() ) . 'wp-admin/', '', false, false, array() );

			/* initialize the API */
			if ( ! WP_Filesystem( $creds ) ) {
				/* any problems and we exit */
				return false;
			}

			global $wp_filesystem;

			return $wp_filesystem;
			/* do our file manipulations below */
		} elseif ( defined( 'FTP_USER' ) ) {
			$creds = request_filesystem_credentials( trailingslashit( site_url() ) . 'wp-admin/', '', false, false, array() );

			/* Initialize the API */
			if ( ! WP_Filesystem( $creds ) ) {
				/* Any problems and we exit */
				return false;
			}

			global $wp_filesystem;

			return $wp_filesystem;
		} else {
			return false;
		}
	}
}