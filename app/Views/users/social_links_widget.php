<?php

//links of the platforms enabled in Settings > Setup > Social links
$social_links_library = new \App\Libraries\Social_links();
echo $social_links_library->get_user_links_html($weblinks);
