<?php namespace RAHA\Blog\Components;

use Cms\Classes\ComponentBase;
use RAHA\Blog\Models\Series  as SeriesModel;
use RAHA\Blog\Models\Category as BlogCategory;
use Cms\Classes\CmsPropertyHelper;
use Cms\Classes\Page;
use Request;
use App;
use DB;

class Categories extends ComponentBase
{
    public $categories;
    public $categoryPage;
    public $currentCategorySlug;
    
    public function componentDetails()
    {
        return [
            'name'        => 'raha.blog::lang.components.categories.details.name',
            'description' => 'raha.blog::lang.components.categories.details.description'
        ];
    }

    public function defineProperties()
    {
        return [
	        'series' => [
                'description' => 'raha.blog::lang.components.bloglist.properties.filter_series.description',
                'title'       => 'raha.blog::lang.components.bloglist.properties.filter_series.title',
                'default'     => '',
                'type'        => 'dropdown',
                'group'=>'raha.blog::lang.components.bloglist.properties.groups.filter'
            ],
	        'parent' => [
                'title' => 'raha.blog::lang.components.categories.properties.parent.title',
                'description' => 'raha.blog::lang.components.categories.properties.parent.description',
                'type'=>'dropdown',
                'default' => '',
                'group'=>'raha.blog::lang.components.categories.properties.groups.filter'
            ],
            'categoryPage' => [
                'title' => 'raha.blog::lang.components.categories.properties.categorypage.title',
                'description' => 'raha.blog::lang.components.categories.properties.categorypage.description',
                'type'=>'dropdown',
                'default' => '',
                'group'=>'raha.blog::lang.components.categories.properties.groups.rendering'
            ],
        ];
    }

    public function getCategoryPageOptions()
    {
        return Page::sortBy('baseFileName')->lists('baseFileName', 'baseFileName');
    }
    
    public function getParentOptions()
    {
        $ParentOptions = array(''=>'-- chose one --');
        $pages = Page::sortBy('baseFileName')->lists('baseFileName', 'baseFileName');
        
        $ParentOptions = array_merge($ParentOptions, $pages);
        
        //\Log::info($ParentOptions);
        return $ParentOptions;
    }
    
    public function getSeriesOptions()
    {
        $SeriesOptions = array(''=>'-- chose one --');
        $series = SeriesModel::select('id', 'name')->get()->all();
        foreach($series as $s){
	        $SeriesOptions[$s->id] = $s->name;
        }

        //\Log::info($ParentOptions);
        return $SeriesOptions;
    }

    public function onRun()
    {

        $this->categories = $this->page['blogCategories'] = $this->loadCategories();
        $this->categoryPage = $this->page['blogCategoryPage'] = $this->property('categoryPage');

    }

    protected function loadCategories()
    {
        $categories = BlogCategory::orderBy('name');
        
        if($this->property('parent') == ''){
            $categories->whereExists(function($query) {
                $query->select(DB::raw(1))
                ->from('raha_blog_posts')
                ->whereNotNull('raha_blog_posts.published')
                ->where('published', 1)
                ->whereRaw('raha_blog_categories.id = raha_blog_posts.categories_id');
                
                if ($this->property('series')){
		            $series = $this->property('series');
		            $query->whereRaw("raha_blog_posts.series_id = '$series'");
		        }
            });
        }else{
            $categories->whereExists(function($query) {

                $parent = $this->property('parent');
                
                $query->select(DB::raw(1))
                ->from('raha_blog_posts')
                ->whereNotNull('raha_blog_posts.published')
                ->where('parent',$parent)
                ->where('published', 1)
                ->whereRaw('raha_blog_categories.id = raha_blog_posts.categories_id');
                
                if ($this->property('series')){
		            $series = $this->property('series');
		            $query->where("raha_blog_posts.series_id = '$series'");
		        }
            });
        }

        return $categories->get()->all();
    }
}