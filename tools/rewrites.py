"""Manage only the WordPress rewrite block, preserving all other host directives."""
import re
def merge_wordpress_rules(original,block):
 text=original.decode('utf-8') if original else ''
 if text.count('# BEGIN WordPress')!=text.count('# END WordPress') or text.count('# BEGIN WordPress')>1:raise ValueError('Ambiguous WordPress rewrite block')
 if '# BEGIN WordPress' in text:return re.sub(r'# BEGIN WordPress.*?# END WordPress',lambda _:block.strip(),text,flags=re.S).encode()
 return (text.rstrip()+'\n\n'+block.strip()+'\n').lstrip('\n').encode()
