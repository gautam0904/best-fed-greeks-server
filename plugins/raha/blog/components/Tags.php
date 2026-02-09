<?php namespace RAHA\Blog\Components;

use Cms\Classes\ComponentBase;
use RAHA\Blog\Models\Series  as SeriesModel;
use RAHA\Blog\Models\Tag as BlogTag;
use Cms\Classes\CmsPropertyHelper;
use Cms\Classes\Page;
use Request;
use App;
use DB;

class Tags extends ComponentBase
{
    public $tags;
    public $TagPage;
    public $currentTagSlug;
    
    public function componentDetails()
    {
        return [
            'name'        => 'raha.blog::lang.components.tags.details.name',
            'description' => 'raha.blog::lang.components.tags.details.description'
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
                'title' => 'raha.blog::lang.components.tags.properties.parent.title',
                'description' => 'raha.blog::lang.components.tags.properties.parent.description',
                'type'=>'dropdown',
                'default' => '',
                'group'=>'raha.blog::lang.components.tags.properties.groups.filter'
            ],
            'TagPage' => [
                'title' => 'raha.blog::lang.components.tags.properties.tagpage.title',
                'description' => 'raha.blog::lang.components.tags.properties.tagpage.description',
                'type'=>'dropdown',
                'default' => '',
                'group'=>'raha.blog::lang.components.tags.properties.groups.rendering'
            ],
        ];
    }

    public function getTagPageOptions()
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
        $this->tags = $this->page['blogTags'] = $this->loadTags();
        $this->TagPage = $this->page['blogTagPage'] = $this->property('TagPage');
    }

    protected function loadTags()
    {
        $tags = BlogTag::orderBy('name');
        
        if($this->property('parent') == ''){
            $tags->whereExists(function($query) {
                $query->select(DB::raw(1))
                ->from('raha_blog_post_tags')
                ->join('raha_blog_posts', 'raha_blog_posts.id', '=', 'raha_blog_post_tags.post_id')
                ->where('raha_blog_posts.published', 1)
                ->whereRaw('raha_blog_tags.id = raha_blog_post_tags.tag_id');
                
                if ($this->property('series')){
		            $series = $this->property('series');
		            $query->whereRaw("raha_blog_posts.series_id = '$series'");
		        }
            });
        }else{
            $tags->whereExists(function($query) {
            
                $parent = $this->property('parent');
                
                $query->select(DB::raw(1))
                ->from('raha_blog_post_tags')
                ->join('raha_blog_posts', 'raha_blog_posts.id', '=', 'raha_blog_post_tags.post_id')
                ->where('raha_blog_posts.published', 1)
                ->where('raha_blog_posts.parent',$parent)
                ->whereRaw('raha_blog_tags.id = raha_blog_post_tags.tag_id');
                
                if ($this->property('series')){
		            $series = $this->property('series');
		            $query->whereRaw("raha_blog_posts.series_id = '$series'");
		        }
            });
            
        }

        return $tags->get()->all();
    }
}