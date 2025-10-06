<?php
/*
 * This will show all the events
 */
$events = new WP_Query(
        [
    "post_type" => "event",
    "posts_per_page" => -1
        ]
);
if ($events->have_posts()):
    $locations = [];
    $dates = [];
    ?>
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="row pb-5">
                    <div class="col-lg-3">
                        <select  class="form-select" id="select_location" >
                        </select>
                    </div>
                    <div class="col-lg-3">
                        <select class="form-select" id="select_dates" >
                        </select>
                    </div>
                </div>
            </div>
            <div id="loader" style="display:none;"></div>
            <div class="col-lg-12" id="events_all_post">
                <div class="row">
                    <?php while ($events->have_posts()) : $events->the_post(); ?>
                        <?php
                        $image = get_the_post_thumbnail_url(get_the_ID(), "medium");
                        $date = sanitize_text_field(get_post_meta(get_the_ID(), 'event_date', true));
                        $location = sanitize_text_field(get_post_meta(get_the_ID(), 'location', true));
                        $organizerName = sanitize_text_field(get_post_meta(get_the_ID(), 'organizer_name', true));
                        $locations[] = $location;
                        $dates[] = $date;
                        ?>
                        <div class="col-lg-3 card mx-3" style="width: 18rem;">
                            <?php if (!empty($image)) { ?>
                                <img class="card-img-top pt-2 pb-2" src="<?php echo $image; ?>" alt="<?php echo get_the_title(); ?>">
                            <?php } ?>
                            <div class="card-body">
                                <h2><?php the_title(); ?></h2>
                                <p>
                                    <?php
                                    echo "<strong>Date: </strong>" . $date;
                                    ?>
                                </p>
                                <p>
                                    <?php
                                    echo "<strong>Location:</strong> " . $location;
                                    ?>
                                </p>
                                <p>
                                    <?php
                                    echo "<strong>Organizer Name: </strong>" . $organizerName;
                                    ?>
                                </p>
                            </div>
                        </div>
                    <?php endwhile;  ?>
                    <div id="locations_dates" data-locations="<?php echo implode(",", $locations); ?>" data-dates="<?php echo implode(",", $dates); ?>"></div>
                    <?php wp_reset_postdata(); ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

