<?php
// Regression test with a mock Joomla input and actual view. Standalone or from layout.php.
namespace Joomla\CMS\MVC\View {
    class HtmlView { public function display($tpl=null) {} }
}
namespace Joomla\CMS\Uri {
    class Uri { public static function root(): string { return '/'; } }
}
namespace Joomla\CMS {
    class Factory { public static object $app; public static function getApplication(): object { return self::$app; } }
}
namespace STG\Component\Stgbuilder\Administrator\Service {
    class TemplateStyle {
        public static int $lastId=-999;
        public static function access():void {}
        public static function list():array { return [['id'=>7,'title'=>'Piloto']]; }
        public static function row(int $id=0):array { self::$lastId=$id;return ['id'=>$id?:7,'params'=>'{}']; }
        public static function params(array $r):array { return json_decode($r['params'],true); }
    }
}
namespace {
    if(!defined('_JEXEC'))define('_JEXEC',1);
    require_once __DIR__.'/../component/administrator/src/Service/Layout.php';
    require_once __DIR__.'/../component/administrator/src/Service/Theme.php';
    require_once __DIR__.'/../component/administrator/src/View/Theme/HtmlView.php';
    $input=new class {
        public array $values=[];
        public function getInt($key,$default=null) { return array_key_exists($key,$this->values)?$this->values[$key]:$default; }
    };
    $app=new class($input) {
        public function __construct(public object $input){}
        public function getDocument():object{return $this;}
        public function getWebAssetManager():object{return $this;}
        public function registerAndUseStyle(...$args):void{}
        public function registerAndUseScript(...$args):void{}
        public function setHeader(...$args):void{}
    };
    \Joomla\CMS\Factory::$app=$app;
    foreach([[[],0],[['style_id'=>null],0],[['style_id'=>7],7]] as [$values,$id]){
        $input->values=$values;
        $view=new \STG\Component\Stgbuilder\Administrator\View\Theme\HtmlView();
        $view->display();
        if(\STG\Component\Stgbuilder\Administrator\Service\TemplateStyle::$lastId!==$id||$view->row['id']!==7)throw new \RuntimeException('Theme route ID regression');
    }
    echo "OK Theme view with absent, null and explicit style ID\n";
}
