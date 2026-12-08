<?php

namespace Database\Seeders;

use App\Models\Skill;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Starter skills, so developers and clients can pick from a list instead of an empty one.
 * Safe to re-run: existing skills (matched by slug) are left as they are.
 */
class SkillSeeder extends Seeder
{
    private const SKILLS = [
        'Frontend' => ['HTML', 'CSS', 'JavaScript', 'TypeScript', 'React', 'Vue.js', 'Next.js', 'Nuxt', 'Angular', 'Tailwind CSS', 'Bootstrap', 'Alpine.js'],
        'Backend' => ['PHP', 'Laravel', 'CodeIgniter', 'Node.js', 'Express.js', 'NestJS', 'Python', 'Django', 'FastAPI', 'Flask', 'Go', 'Java', 'Spring Boot', 'Ruby on Rails', 'C#', '.NET', 'REST API', 'GraphQL'],
        'Mobile' => ['Flutter', 'Dart', 'React Native', 'Kotlin', 'Android', 'Swift', 'iOS'],
        'Database' => ['MySQL', 'PostgreSQL', 'MongoDB', 'Redis', 'SQLite', 'Firebase', 'Supabase'],
        'DevOps & Cloud' => ['Docker', 'Kubernetes', 'AWS', 'Google Cloud', 'Azure', 'Linux', 'Nginx', 'CI/CD', 'Git'],
        'Design' => ['UI/UX Design', 'Figma', 'Adobe XD', 'Prototyping', 'Graphic Design'],
        'Data & AI' => ['Data Analysis', 'Machine Learning', 'TensorFlow', 'PyTorch', 'Pandas', 'Power BI', 'LLM Integration'],
        'Other' => ['WordPress', 'Shopify', 'SEO', 'Payment Gateway', 'Unit Testing', 'Web Scraping'],
    ];

    public function run(): void
    {
        foreach (self::SKILLS as $category => $names) {
            foreach ($names as $name) {
                Skill::firstOrCreate(
                    ['slug' => Str::slug($name)],
                    ['name' => $name, 'category' => $category, 'is_active' => true],
                );
            }
        }
    }
}
