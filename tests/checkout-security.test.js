const test = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const path = require('node:path');
const code=fs.readFileSync(path.join(__dirname,'../hfo-golf-registration/assets/js/hfo-golf-checkout-security.js'),'utf8');
function setup(captcha, trapValue='') {
  let middleware, nextCalls=0, last;
  function element(){return {style:{},value:trapValue,setAttribute(){},appendChild(){}}}
  const document={body:{querySelector:()=>({value:trapValue}),appendChild(){}},createElement:element};
  const window={location:{origin:'https://example.test'},wp:{apiFetch:{use(fn){middleware=fn}}},grecaptcha:captcha,setTimeout,clearTimeout,HFOGolfCheckoutSecurity:{siteKey:'test-site',action:'hfo_golf_checkout',trapField:'website',tokenField:'token',errorMessage:'Try again'}};
  vm.runInNewContext(code,{window,document,Promise,URL,Headers,Object});
  const invoke=opts=>middleware(opts, incoming=>{nextCalls++;last=incoming;return Promise.resolve('ok')});
  return {invoke,peek:()=>({nextCalls,last})};
}
test('checkout POST adds fresh proof without changing payment data or existing headers',async()=>{
  let count=0;
  const u=setup({ready:f=>f(),execute:(key,opts)=>{assert.equal(opts.action,'hfo_golf_checkout');return Promise.resolve('new-'+ ++count)}});
  const data={payment_method:'example'};
  const request={path:'/wc/store/v1/checkout',method:'POST',headers:{Nonce:'example-nonce'},data};
  await u.invoke(request);
  assert.equal(u.peek().last.headers['x-hfo-checkout-token'],'new-1');
  assert.equal(u.peek().last.headers.nonce,'example-nonce');
  assert.equal(u.peek().last.headers['x-hfo-checkout-trap'],'empty');
  assert.equal(u.peek().last.data,data);
  await u.invoke(request);assert.equal(u.peek().last.headers['x-hfo-checkout-token'],'new-2');
});
test('checkout read, edit, other endpoint and cross-origin untouched',async()=>{
 const u=setup(undefined);
 for(const request of [{path:'/wc/store/v1/checkout',method:'GET'},{path:'/wc/store/v1/checkout',method:'POST',headers:{'X-HTTP-Method-Override':'PUT'}},{path:'/wc/store/v1/cart',method:'POST'},{url:'https://other.test/wp-json/wc/store/v1/checkout',method:'POST'}]) {
  await u.invoke(request);assert.equal(u.peek().last,request);
 }
});
test('missing captcha library fails closed',async()=>{
 const u=setup(undefined);
 await assert.rejects(u.invoke({path:'/wc/store/v1/checkout',method:'POST'}),{code:'hfo_checkout_verification_failed'});
 assert.equal(u.peek().nextCalls,0);
});
test('filled honeypot fails closed',async()=>{
 const u=setup({ready:f=>f(),execute:()=>Promise.resolve('token')},'bot');
 await assert.rejects(u.invoke({path:'/wc/store/v1/checkout',method:'POST'}),{code:'hfo_checkout_verification_failed'});
 assert.equal(u.peek().nextCalls,0);
});
test('duplicate request while token pending is rejected',async()=>{
 let resolve;const u=setup({ready:f=>f(),execute:()=>new Promise(r=>{resolve=r})});
 const request={path:'/wc/store/v1/checkout',method:'POST'};
 const first=u.invoke(request);await assert.rejects(u.invoke(request),{code:'hfo_checkout_verification_failed'});
 resolve('token');await first;assert.equal(u.peek().nextCalls,1);
});
test('existing order route and rest_route query are protected',async()=>{
 const u=setup({ready:f=>f(),execute:()=>Promise.resolve('token')});
 await u.invoke({url:'https://example.test/?rest_route=%2Fwc%2Fstore%2Fv1%2Fcheckout%2F123',method:'POST'});
 assert.equal(u.peek().last.headers['x-hfo-checkout-token'],'token');
});
