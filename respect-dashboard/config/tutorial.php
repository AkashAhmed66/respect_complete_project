<?php

return [

    /*
    | Folder holding the tutorial videos (.mp4). Lessons are shown in the natural order of their file names,
    | so "2. Employees.mp4" comes before "10. Reports.mp4". Super admins add, rename and delete videos on the
    | Tutorial page; renaming a file is how a lesson is moved.
    */
    'directory' => public_path('videos'),

    // Largest upload accepted by the app, in kilobytes (PHP's upload_max_filesize / post_max_size still apply).
    'max_kilobytes' => 512000,

];
