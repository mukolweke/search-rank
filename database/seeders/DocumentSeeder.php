<?php

namespace Database\Seeders;

use App\Services\DocumentProcessor;
use Illuminate\Database\Seeder;

class DocumentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $processor = app(DocumentProcessor::class);

        $documents = [
            [
                'title' => 'Introduction to PHP',
                'content' => 'PHP is a general-purpose scripting language geared toward web development. PHP was originally created by Rasmus Lerdorf in 1994. The PHP reference implementation is now produced by The PHP Group. PHP stands for PHP: Hypertext Preprocessor.',
            ],
            [
                'title' => 'JavaScript Basics',
                'content' => 'JavaScript is a programming language that is one of the core technologies of the World Wide Web. JavaScript enables interactive web pages and is an essential part of web applications. The vast majority of websites use it for client-side page behavior.',
            ],
            [
                'title' => 'Python Programming',
                'content' => 'Python is a high-level, general-purpose programming language. Its design philosophy emphasizes code readability with the use of significant indentation. Python is dynamically typed and garbage-collected. It supports multiple programming paradigms.',
            ],
            [
                'title' => 'Web Development with Laravel',
                'content' => 'Laravel is a free and open-source PHP web framework. Laravel is used for building web applications using the model-view-controller architectural pattern. Laravel provides expressive syntax and aims to make web development tasks easier.',
            ],
            [
                'title' => 'Vue.js Frontend Framework',
                'content' => 'Vue.js is an open-source model-view-viewmodel front-end JavaScript framework for building user interfaces. Vue is designed from the ground up to be incrementally adoptable. The core library focuses on the view layer only.',
            ],
            [
                'title' => 'Search Algorithms and Information Retrieval',
                'content' => 'Information retrieval is the science of searching for information in documents. TF-IDF is a numerical statistic that reflects how important a word is to a document. BM25 is a ranking function used to estimate the relevance of documents.',
            ],
            [
                'title' => 'Database Indexing',
                'content' => 'A database index is a data structure that improves the speed of data retrieval operations. An index can be created using one or more columns of a database table. Inverted indexes are commonly used for full-text search.',
            ],
            [
                'title' => 'RESTful API Design',
                'content' => 'REST is an architectural style for providing standards between computer systems on the web. RESTful APIs use HTTP requests to perform CRUD operations. REST APIs are stateless and separate client and server concerns.',
            ],
        ];

        foreach ($documents as $doc) {
            $processor->processDocument($doc['title'], $doc['content']);
        }
    }
}
