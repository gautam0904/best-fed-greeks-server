<?php namespace RAHA\Blog;

use App;
use Event;
use Backend;
use Cms\Classes\Theme;
use Cms\Classes\Partial;
use System\Classes\PluginManager;
use System\Classes\PluginBase;
use Backend\Models\User as BackendUserModel;
use Backend\Controllers\Users as BackendUserController;
use RAHA\Blog\Models\Author as ProblogAuthor;;
use RAHA\Blog\Models\Category;
use RAHA\Blog\Models\Tag;
use RAHA\Blog\Classes\TagProcessor;
use Twig\Lexer;

class Plugin extends PluginBase
{

    public function pluginDetails()
    {
        return [
            'name'        => 'raha.blog::lang.plugin.name',
            'description' => 'raha.blog::lang.plugin.description',
            'author'      => 'RAHA Digital',
            'icon'        => 'icon-edit'
        ];
    }

    public function boot()
    {
        Event::listen('pages.menuitem.listTypes', function() {
            return [
                'blog-category'=>'Blog Category',
                'all-blog-categories'=>'All Blog Categories',
                'blog-tag'=>'Blog Tag',
                'all-blog-tags'=>'All Blog Tags',
            ];
        });

        Event::listen('pages.menuitem.getTypeInfo', function($type) {
            if ($type == 'blog-category' || $type == 'all-blog-categories')
                return Category::getMenuTypeInfo($type);

            if ($type == 'blog-tag' || $type == 'all-blog-tags')
                return Tag::getMenuTypeInfo($type);
        });

        Event::listen('pages.menuitem.resolveItem', function($type, $item, $url, $theme) {
            if ($type == 'blog-category' || $type == 'all-blog-categories')
                return Category::resolveMenuItem($item, $url, $theme);

            if ($type == 'blog-tag' || $type == 'all-blog-tags')
                return Tag::resolveMenuItem($item, $url, $theme);
        });

        BackendUserModel::extend(function($model){
            $model->hasOne['author'] = ['RAHA\Blog\Models\Author'];
        });

        BackendUserController::extendFormFields(function($form,$model,$context){
            if ( ! $model instanceof BackendUserModel) {
                return;
            }
            
            // $model->author = ProblogAuthor::getFromUser($model);

            // $form->addTabFields([
            //     'author[bio]' => [
            //         'label' => 'Author Bio',
            //         'tab' => 'Blog',
            //         'type' => 'textarea'
            //     ]
            // ]);
        });
    }

    public function registerComponents()
    {
        return [
            'RAHA\Blog\Components\Post' => 'proBlogPost',
            'RAHA\Blog\Components\Bloglist' => 'proBlogList',
            'RAHA\Blog\Components\Tags' => 'proBlogTags',
            'RAHA\Blog\Components\Categories' => 'proBlogCategories',
            'RAHA\Blog\Components\Archive' => 'proBlogArchive',
            'RAHA\Blog\Components\Related' => 'proBlogRelated',
        ];
    }

    public function registerPageSnippets()
    {
        return [
            //'RAHA\Blog\Components\Post' => 'proBlogPost',
            'RAHA\Blog\Components\Bloglist' => 'proBlogList',
            //'RAHA\Blog\Components\Tags' => 'proBlogTags',
            //'RAHA\Blog\Components\Categories' => 'proBlogCategories',
            //'RAHA\Blog\Components\Archive' => 'proBlogArchive',
            'RAHA\Blog\Components\Related' => 'proBlogRelated',
        ];
    }

    public function registerNavigation()
    {
        return [
            'blog' => [
                'label'       => 'Resources',
                'url'         => Backend::url('raha/blog/posts'),
                'icon'        => 'icon-edit',
                'permissions' => ['raha.blog.*'],
                'order'       => 500,

                'sideMenu' => [
                    'posts' => [
                        'label'       => 'raha.blog::lang.sidemenu.posts',
                        'icon'        => 'icon-list-ul',
                        'url'         => Backend::url('raha/blog/posts'),
                        'permissions' => ['raha.blog.access_blog_posts'],
                    ],
                    'series' => [
                        'label'       => 'raha.blog::lang.sidemenu.series',
                        'icon'        => 'icon-list-alt',
                        'url'         => Backend::url('raha/blog/series'),
                        'permissions' => ['raha.blog.access_blog_posts'],
                    ],
                    'categories' => [
                        'label'       => 'raha.blog::lang.sidemenu.categories',
                        'icon'        => 'icon-list-alt',
                        'url'         => Backend::url('raha/blog/categories'),
                        'permissions' => ['raha.blog.access_blog_posts'],
                    ],
                    'tags' => [
                        'label'       => 'raha.blog::lang.sidemenu.tags',
                        'icon'        => 'icon-tags',
                        'url'         => Backend::url('raha/blog/tags'),
                        'permissions' => ['raha.blog.access_blog_posts'],
                    ],
                ]

            ]
        ];
    }

    public function registerSettings()
    {
        return [
            'settings' => [
                'label'       => 'Blog',
                'description' => 'raha.blog::lang.settings.description',
                'icon'        => 'icon-edit',
                'class'       => 'RAHA\Blog\Models\Settings',
                'order'       => 100,
                'permissions' => ['raha.blog.access_blog_settings']
            ]
        ];
    }

    public function registerFormWidgets()
    {
        return [
            'RAHA\Blog\FormWidgets\Optimizer' => [
                'label' => 'Optimizer',
                'code' => 'optimizer'
            ],
            'RAHA\Blog\FormWidgets\Livetag' => [
                'label' => 'Livetag',
                'code' => 'livetag'
            ],
            'RAHA\Blog\FormWidgets\AuthenticateTwitter' => [
                'label' => 'AuthenticateTwitter',
                'code' => 'authenticatetwiter'
            ],
            'RAHA\Blog\FormWidgets\PostToTwitter' => [
                'label' => 'PostToTwitter',
                'code' => 'posttotwitter'
            ],
            'RAHA\Blog\FormWidgets\PostHistory' => [
                'label' => 'Post History',
                'code' => 'posthistory'
            ]
        ];
    }

    public function registerPermissions()
    {
        return [
            'raha.blog.access_blog_posts' => ['label' => 'Can Manage Blogs', 'tab' => 'Blog'],
            'raha.blog.access_other_posts' => ['label' => 'Can Manage Other Users Blogs', 'tab' => 'Blog'],
            'raha.blog.access_blog_settings' => ['label' => 'Can Manage Blog Settings', 'tab' => 'Blog'],
            'raha.blog.access_blog_can_publish' => ['label' => 'Publish Requires No Approval', 'tab' => 'Blog']
        ];
    }

    public function registerMarkupTags()
    {
        // Check the translate plugin is installed
        $filters = array();
        if (!PluginManager::instance()->exists('RainLab.Translate')) {
            $filters['_'] = ['Lang', 'get'];
            $filters['__'] = ['Lang', 'choice'];
        }

        $filters['truncate_content'] = [$this,'truncateDescription'];

        return [
            'functions' => [
                'getAuthorInfo' => [$this, 'getAuthorInfo'],
                'parseBlogPost' => [$this, 'parseBlogPost'],
                'truncateDescription' => [$this, 'truncateDescription']
            ],
            'filters' => $filters
        ];
    }

    public function parseBlogPost($content)
    {
        $newContent = array();
        $tempContent = preg_split(
            '/\[\[(.*?)\]\]/',
            $content,
            null,
            PREG_SPLIT_DELIM_CAPTURE
        );

        if (is_array($tempContent)) {
            foreach($tempContent as $instance) {
                if (count($tempContent)>1) {
                    $type_set = explode('::',$instance);
                    $type = $type_set[0];
                    if (count($type_set)>1) {
                        $name = $type_set[1];
                        switch($type) {
                            case 'partial':
                                $newContent[]['partial'] = $name;
                                break;
                            case 'component':
                                if (count($type_set)>2) {
                                    $newContent[]['component_vars'] = array('name' => $name,'vars' => $name = $type_set[2]);
                                }
                                else {
                                    $newContent[]['component'] = array('name' => $name);
                                }
                                break;
                        }
                    }
                    else {
                        $newContent[] = $type_set[0];
                    }
                }
                else {
                    $newContent[] = $content;
                }
            }
        }
        return $newContent;
    }

    public function getAuthorInfo($id)
    {
        $user = BackendUserModel::where('id',$id)->first();
        if ($user->avatar) {
            $user->image = $user->avatar->getThumb(100, 100, ['mode' => 'crop']);
        }
        return $user;
    }

    public function truncateDescription($string, $limit, $end='...')
    {
        $with_html_count = strlen($string);
        $without_html_count = strlen(strip_tags($string));
        $html_tags_length = $with_html_count-$without_html_count;

        return str_limit($string, $limit+$html_tags_length, $end);
    }


    /**
     * Check if a plugin exists and is enabled
     * @param plugin ID Namespace.Pluginname
     */
    public static function pluginExists($id)
    {
        $pi = PluginManager::instance();
        if (!$pi->findByIdentifier($id) || $pi->isDisabled($id)) {
            return false;
        }
        return true;
    }

}
