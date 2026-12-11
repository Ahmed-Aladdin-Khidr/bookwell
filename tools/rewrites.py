"""Manage only the WordPress rewrite block, preserving all other host directives."""
import re
def merge_wordpress_rules(original,block):
 text=original.decode('utf-8') if original else ''
 # Static HTML page-cache rewrites can serve stale booking nonces before PHP runs.
 if '# BEGIN W3TC Page Cache core' in text:
  if text.count('# BEGIN W3TC Page Cache core')!=1 or text.count('# END W3TC Page Cache core')!=1:raise ValueError('Ambiguous W3TC page-cache block')
  text=re.sub(r'# BEGIN W3TC Page Cache core.*?# END W3TC Page Cache core\s*','',text,flags=re.S)
 if text.count('# BEGIN WordPress')!=text.count('# END WordPress') or text.count('# BEGIN WordPress')>1:raise ValueError('Ambiguous WordPress rewrite block')
 if '# BEGIN WordPress' in text:return re.sub(r'# BEGIN WordPress.*?# END WordPress',lambda _:block.strip(),text,flags=re.S).encode()
 return (text.rstrip()+'\n\n'+block.strip()+'\n').lstrip('\n').encode()
