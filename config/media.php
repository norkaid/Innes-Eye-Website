<?php

/*
 * Royalty-free stock photos and video (Pexels licence: free to use, no attribution required,
 * https://www.pexels.com/license/). Used only where the centre has not uploaded its own picture
 * in Admin (logo, home/about pictures, product, service, branch, article and team photos).
 * Replace with the centre's own photography before launch; set STOCK_MEDIA=false to turn them off.
 */
return [
    'enabled' => (bool) env('STOCK_MEDIA', true),

    'hero_video' => [
        'mp4' => 'https://videos.pexels.com/video-files/8431811/8431811-hd_2048_1080_25fps.mp4',
        'mp4_small' => 'https://videos.pexels.com/video-files/8431811/8431811-sd_960_506_25fps.mp4',
        'poster' => 'https://images.pexels.com/videos/8431811/pictures/preview-0.jpg',
        'credit' => 'MART PRODUCTION on Pexels',
    ],

    // path => alt text. Paths are relative to https://images.pexels.com/photos/
    'photos' => [
        'exam' => [
            ['6749706/pexels-photo-6749706.jpeg', 'A man having his eyes examined with modern equipment'],
            ['6749735/pexels-photo-6749735.jpeg', 'An optometrist adjusting a trial lens frame during an eye test'],
            ['6749729/pexels-photo-6749729.jpeg', 'A patient being examined with a phoropter'],
            ['6749754/pexels-photo-6749754.jpeg', 'An eye doctor discussing results with a patient'],
            ['6749708/pexels-photo-6749708.jpeg', 'A slit-lamp examination in a clinic'],
            ['6749730/pexels-photo-6749730.jpeg', 'A smiling patient holding a trial frame'],
            ['5996647/pexels-photo-5996647.jpeg', 'A young girl having an eye test'],
            ['6749734/pexels-photo-6749734.jpeg', 'An optometrist using a phoropter'],
        ],
        'store' => [
            ['5201890/pexels-photo-5201890.jpeg', 'A woman choosing glasses from a display wall'],
            ['5201896/pexels-photo-5201896.jpeg', 'Frames on a well-lit shelf in an optician\'s store'],
            ['5621829/pexels-photo-5621829.jpeg', 'A mother and child choosing glasses together'],
            ['5201985/pexels-photo-5201985.jpeg', 'A woman trying on glasses in an optical store'],
            ['5201933/pexels-photo-5201933.jpeg', 'A wall of frames in an optical store'],
        ],
        'people' => [
            ['18252410/pexels-photo-18252410/free-photo-of-smiling-woman-in-doctor-gown-fixing-eyeglasses.jpeg', 'A smiling optometrist adjusting her glasses'],
            ['8044099/pexels-photo-8044099.jpeg', 'Side profile of a man wearing glasses'],
            ['3878806/pexels-photo-3878806.jpeg', 'A man in glasses and a denim jacket'],
            ['8053345/pexels-photo-8053345.jpeg', 'A man with a beard and glasses'],
            ['6591641/pexels-photo-6591641.jpeg', 'A man reading with his glasses on'],
        ],
        'frames' => [
            ['25389281/pexels-photo-25389281/free-photo-of-black-eyeglasses-on-white-background.jpeg', 'Black eyeglasses'],
            ['13430490/pexels-photo-13430490.jpeg', 'Metal-framed eyeglasses'],
            ['131018/pexels-photo-131018.jpeg', 'Black wayfarer eyeglasses'],
            ['7063515/pexels-photo-7063515.jpeg', 'Red and black eyeglasses'],
            ['32398468/pexels-photo-32398468/free-photo-of-minimalist-black-and-white-eyeglasses-on-white-surface.jpeg', 'Black metal eyeglasses'],
            ['25389282/pexels-photo-25389282/free-photo-of-close-up-on-black-glasses-against-white-background.jpeg', 'Black rectangular eyeglasses'],
            ['13430471/pexels-photo-13430471.jpeg', 'Patterned eyeglasses'],
            ['4983359/pexels-photo-4983359.jpeg', 'Eyewear with clear lenses'],
            ['5752242/pexels-photo-5752242.jpeg', 'Fashion eyeglasses from above'],
            ['5842848/pexels-photo-5842848.jpeg', 'Eyeglasses casting a soft shadow'],
        ],
        'flatlay' => [
            ['5996748/pexels-photo-5996748.jpeg', 'Glasses resting on an eye chart'],
            ['7357970/pexels-photo-7357970.jpeg', 'A colourful collection of eyeglasses'],
            ['4439427/pexels-photo-4439427.jpeg', 'Eyeglasses and a notepad'],
            ['36569539/pexels-photo-36569539/free-photo-of-eye-care-essentials-contact-lenses-and-eyeglasses.jpeg', 'Contact lenses, case and glasses'],
        ],
    ],
];
