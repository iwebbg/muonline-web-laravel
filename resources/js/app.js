//
import Alpine from 'alpinejs';
import { itemBrowser } from './item-browser';
import { serverStatusBoard } from './server-status-board';
import {
    accountPanel,
    applicationNavigation,
    contentManager,
    creditPackageManager,
    creditExchangeOfferEditor,
    downloadManager,
    eventSchedule,
    gameServerManager,
    gameMasterManager,
    itemInspector,
    itemAdvancedOptions,
    itemGrantManager,
    launchCountdown,
    marketExpiry,
    hallOfFamePicker,
    inviteLink,
    moderationPanel,
    rankingBoard,
    rankingExplorer,
    rankingLevelDetails,
    registrationRecaptcha,
    shopOfferEditor,
    walletManager,
    vipPurchaseManager,
    zenBankPanel,
} from './muonline';

window.Alpine = Alpine;

Alpine.data('accountPanel', accountPanel);
Alpine.data('applicationNavigation', applicationNavigation);
Alpine.data('contentManager', contentManager);
Alpine.data('creditPackageManager', creditPackageManager);
Alpine.data('creditExchangeOfferEditor', creditExchangeOfferEditor);
Alpine.data('downloadManager', downloadManager);
Alpine.data('eventSchedule', eventSchedule);
Alpine.data('gameServerManager', gameServerManager);
Alpine.data('gameMasterManager', gameMasterManager);
Alpine.data('itemInspector', itemInspector);
Alpine.data('itemBrowser', itemBrowser);
Alpine.data('itemAdvancedOptions', itemAdvancedOptions);
Alpine.data('itemGrantManager', itemGrantManager);
Alpine.data('inviteLink', inviteLink);
Alpine.data('launchCountdown', launchCountdown);
Alpine.data('marketExpiry', marketExpiry);
Alpine.data('moderationPanel', moderationPanel);
Alpine.data('hallOfFamePicker', hallOfFamePicker);
Alpine.data('rankingBoard', rankingBoard);
Alpine.data('rankingExplorer', rankingExplorer);
Alpine.data('rankingLevelDetails', rankingLevelDetails);
Alpine.data('registrationRecaptcha', registrationRecaptcha);
Alpine.data('serverStatusBoard', serverStatusBoard);
Alpine.data('shopOfferEditor', shopOfferEditor);
Alpine.data('walletManager', walletManager);
Alpine.data('vipPurchaseManager', vipPurchaseManager);
Alpine.data('zenBankPanel', zenBankPanel);

Alpine.start();
