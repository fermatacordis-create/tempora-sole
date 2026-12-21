<?php

declare(strict_types=1);

namespace NotoriusVision\Tempora\Controller\Adminhtml\Schedule;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\View\Element\Text;
use NotoriusVision\Tempora\Model\MagentoHost;
use Tempora\Web\Denied;
use Tempora\Web\Kit;

/** Pantalla de Tempora. Magento ya ha comprobado la sesión, el permiso y la clave del formulario. */
class Index extends Action implements HttpGetActionInterface, HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'NotoriusVision_Tempora::schedule';

    public function __construct(Context $context, private readonly MagentoHost $host)
    {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        $this->host->start(true);
        if ($this->getRequest()->isPost()) {
            $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
            try {
                return $redirect->setUrl(Kit::post());
            } catch (Denied) {
                $this->messageManager->addErrorMessage((string) __('Invalid Form Key. Please refresh the page.'));

                return $redirect->setUrl($this->host->adminUrl([]));
            }
        }

        $found = Kit::search();
        if ($found !== null) {
            return $this->resultFactory->create(ResultFactory::TYPE_RAW)->setHeader('Content-Type', 'application/json', true)->setContents($found);
        }

        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->setActiveMenu(self::ADMIN_RESOURCE);
        $page->getConfig()->getTitle()->prepend('Tempora SOLΞ');
        $page->addContent($page->getLayout()->createBlock(Text::class)->setText(Kit::admin()));

        return $page;
    }
}
