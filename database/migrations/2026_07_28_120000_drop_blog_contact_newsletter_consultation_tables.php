<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Drop blog, contact, newsletter, and consultation tables.
     */
    public function up(): void
    {
        Schema::dropIfExists('blog_post_tag');
        Schema::dropIfExists('blog_posts');
        Schema::dropIfExists('blog_tags');
        Schema::dropIfExists('blog_categories');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('consultation_requests');
        Schema::dropIfExists('newsletter_subscribers');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Tables were removed permanently; recreate via original migrations if needed.
    }
};
